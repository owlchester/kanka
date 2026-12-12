
import { computePosition, flip, shift, size } from '@floating-ui/dom'
import { posToDOMRect, VueRenderer } from '@tiptap/vue-3'
import MentionList from './MentionList.vue'
import { suggestionPopupDimensions } from '../suggestionPopup.js'

interface MentionItem {
    id?: string
    name: string
    image?: string
    image_alt?: string
    url?: string
    mention?: string
    type?: string
    aliases?: any
    alias_name?: string
    alias_id?: number
    inject?: string
    value?: string
    section: 'entities' | 'posts' | 'new' | 'attributes'
}

// A native <dialog> shown via showModal() renders in the browser's "top layer", above
// all regular content regardless of z-index. A body-appended popup would render behind
// it, so append into the open dialog instead when the editor lives inside one.
const appendTarget = (editor): Element => editor.view.dom.closest('dialog[open]') ?? document.body

const updatePosition = (editor, element) => {
    const virtualElement = {
        getBoundingClientRect: () => posToDOMRect(editor.view, editor.state.selection.from, editor.state.selection.to),
    }

    element.style.position = 'fixed'
    element.style.width = 'max-content'

    computePosition(virtualElement, element, {
        placement: 'bottom-start',
        strategy: 'fixed',
        middleware: [
            flip({ padding: 8 }),
            shift({ padding: 8 }),
            size({
                padding: 8,
                apply({ availableWidth, availableHeight, elements }) {
                    const dimensions = suggestionPopupDimensions(availableWidth, availableHeight)

                    elements.floating.style.maxWidth = `${dimensions.maxWidth}px`
                    elements.floating.style.maxHeight = `${dimensions.maxHeight}px`
                },
            }),
        ],
    }).then(({ x, y, strategy }) => {
        element.style.position = strategy
        element.style.left = `${x}px`
        element.style.top = `${y}px`
    })
}

export default (mentionsUrl: string, onEntityAdded?: (entity: any) => void, options?: { allowNew?: boolean }) => {
    let abortController: AbortController | null = null
    let isFetching = false

    return {
        char: '@',

        items: async ({ query }: { query: string }): Promise<MentionItem[]> => {
            // Only query if we have at least 3 characters
            if (query.length < 3) {
                isFetching = false
                return []
            }

            // Cancel previous request if it exists
            if (abortController) {
                abortController.abort()
            }

            const controller = new AbortController()
            abortController = controller
            isFetching = true

            try {
                const url = new URL(mentionsUrl)
                url.searchParams.set('q', query)

                const response = await fetch(url.toString(), {
                    signal: controller.signal,
                })

                if (!response.ok) {
                    return []
                }

                const data = await response.json()
                const items: MentionItem[] = []

                // Map entities
                if (data.entities?.length) {
                    data.entities.forEach((item: any) => {
                        items.push({
                            id: item.id,
                            name: item.name,
                            image: item.image,
                            image_alt: item.image_alt,
                            url: item.url,
                            aliases: item.aliases,
                            alias_name: item.alias_name,
                            alias_id: item.alias_id,
                            mention: item.mention,
                            type: item.type,
                            section: 'entities',
                        })
                    })
                }

                // Map posts
                if (data.posts?.length) {
                    data.posts.forEach((item: any) => {
                        items.push({
                            id: item.id,
                            name: item.name,
                            inject: item.inject,
                            section: 'posts',
                        })
                    })
                }

                // Map attributes
                if (data.attributes?.length) {
                    data.attributes.forEach((item: any) => {
                        items.push({
                            id: item.id,
                            name: item.name,
                            value: item.value,
                            inject: item.inject,
                            section: 'attributes',
                        })
                    })
                }

                // Map new entity suggestions
                if (options?.allowNew !== false && data.new?.length) {
                    data.new.forEach((item: any) => {
                        items.push({
                            name: item.name,
                            type: item.type,
                            inject: item.inject,
                            section: 'new',
                        })
                    })
                }

                return items
            } catch (error: any) {
                // Ignore abort errors
                if (error.name === 'AbortError') {
                    return []
                }
                console.error('Error fetching mentions:', error)
                return []
            } finally {
                if (abortController === controller) {
                    isFetching = false
                }
            }
        },

        render: () => {
            let component

            return {
                onStart: (props: any) => {
                    component = new VueRenderer(MentionList, {
                        props: {
                            items: props.items,
                            command: (item: MentionItem) => {
                                // Add entity to the mentions array if callback provided
                                // Only for actual entities (not posts, new, or attributes)
                                if (onEntityAdded && item.section === 'entities') {
                                    onEntityAdded({
                                        id: parseInt(item.id),
                                        name: item.name,
                                        type: item.type,
                                        image: item.image,
                                        image_alt: item.image_alt,
                                        url: item.url,
                                        aliases: item.aliases,
                                    })
                                }

                                // Execute the original command
                                props.command(item)
                            },
                            loading: isFetching,
                            query: props.query || '',
                        },
                        editor: props.editor,
                    })

                    if (!props.clientRect) {
                        return
                    }

                    component.element.style.zIndex = '1060'

                    appendTarget(props.editor).appendChild(component.element)

                    updatePosition(props.editor, component.element)
                },

                onBeforeUpdate(props: any) {
                    if (component && props.query && props.query.length >= 3) {
                        component.updateProps({
                            loading: true,
                            query: props.query,
                        })
                    }
                },

                onUpdate(props: any) {
                    // Update the command wrapper with the new command
                    const wrappedCommand = (item: MentionItem) => {
                        // Only add to mentions for actual entities
                        if (onEntityAdded && item.section === 'entities') {
                            onEntityAdded({
                                id: parseInt(item.id),
                                name: item.name,
                                type: item.type,
                                image: item.image,
                                image_alt: item.image_alt,
                                url: item.url,
                                aliases: item.aliases,
                            })
                        }
                        props.command(item)
                    }

                    component.updateProps({
                        items: props.items,
                        command: wrappedCommand,
                        loading: isFetching,
                        query: props.query || '',
                    })

                    if (!props.clientRect) {
                        return
                    }

                    updatePosition(props.editor, component.element)
                },

                onKeyDown(props: any) {
                    if (props.event.key === 'Escape') {
                        props.event.preventDefault()
                        props.event.stopPropagation()
                        component.destroy()

                        return true
                    }

                    return component.ref?.onKeyDown(props)
                },

                onExit() {
                    component.destroy()
                },
            }
        },
    }
}
