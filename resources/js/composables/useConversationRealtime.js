import { onBeforeUnmount, ref } from 'vue'
import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

window.Pusher = Pusher

const TYPING_EVENT = 'typing'
const TYPING_THROTTLE_MS = 1500
const TYPING_EXPIRY_MS = 3500

export function useConversationRealtime(realtimeConfig, { onMessageChanged, onConnectionError } = {}) {
    const connected = ref(false)
    const connectionError = ref(false)
    const activeUsers = ref([])
    const typingUsers = ref([])

    let echo = null
    let channel = null
    let privateChannel = null
    let lastTypingSentAt = 0
    let notifiedError = false
    const expiryTimers = new Map()

    function markConnected() {
        connected.value = true
        connectionError.value = false
        notifiedError = false
    }

    function markDisconnected(isError = false) {
        connected.value = false
        if (isError) {
            connectionError.value = true
            if (!notifiedError) {
                notifiedError = true
                onConnectionError?.()
            }
        }
    }

    function clearTypingUser(userId) {
        const timer = expiryTimers.get(userId)
        if (timer) {
            clearTimeout(timer)
            expiryTimers.delete(userId)
        }
        typingUsers.value = typingUsers.value.filter(item => item.userId !== userId)
    }

    function upsertTypingUser(payload) {
        const existingIndex = typingUsers.value.findIndex(item => item.userId === payload.userId)
        const entry = {
            userId: payload.userId,
            name: payload.name,
            avatar: payload.avatar ?? null,
        }
        if (existingIndex >= 0) {
            const copy = [...typingUsers.value]
            copy[existingIndex] = entry
            typingUsers.value = copy
        } else {
            typingUsers.value = [...typingUsers.value, entry]
        }

        const prevTimer = expiryTimers.get(payload.userId)
        if (prevTimer) {
            clearTimeout(prevTimer)
        }
        expiryTimers.set(
            payload.userId,
            setTimeout(() => clearTypingUser(payload.userId), TYPING_EXPIRY_MS),
        )
    }

    if (realtimeConfig?.key && realtimeConfig?.channel) {
        echo = new Echo({
            broadcaster: 'reverb',
            key: realtimeConfig.key,
            wsHost: realtimeConfig.host,
            wsPort: realtimeConfig.port,
            wssPort: realtimeConfig.port,
            forceTLS: realtimeConfig.scheme === 'https',
            enabledTransports: ['ws', 'wss'],
        })

        const connection = echo.connector?.pusher?.connection
        connection?.bind('connected', () => {
            markConnected()
        })
        connection?.bind('disconnected', () => {
            markDisconnected(false)
        })
        connection?.bind('unavailable', () => {
            markDisconnected(true)
        })
        connection?.bind('error', () => {
            markDisconnected(true)
        })

        channel = echo.join(realtimeConfig.channel)

        channel.here((users) => {
            markConnected()
            activeUsers.value = dedupeUsers(users)
        })

        channel.joining((user) => {
            activeUsers.value = dedupeUsers([...activeUsers.value, user])
        })

        channel.leaving((user) => {
            activeUsers.value = activeUsers.value.filter(item => item.id !== user.id)
            clearTypingUser(user.id)
        })

        channel.listen('.ConversationMessageChanged', (payload) => {
            onMessageChanged?.(payload)
        })

        channel.listenForWhisper(TYPING_EVENT, (payload) => {
            if (!payload || payload.userId === realtimeConfig.user?.id) {
                return
            }
            if (payload.stopped) {
                clearTypingUser(payload.userId)
                return
            }
            upsertTypingUser(payload)
        })

        channel.error(() => {
            markDisconnected(true)
        })

        if (realtimeConfig.user?.id) {
            privateChannel = echo.private(`${realtimeConfig.channel}.user.${realtimeConfig.user.id}`)
            privateChannel.listen('.ConversationMessageChanged', (payload) => {
                onMessageChanged?.(payload)
            })
        }
    }

    function sendTyping(name, avatar = null) {
        if (!channel || !realtimeConfig?.user?.id) {
            return
        }
        const now = Date.now()
        if (now - lastTypingSentAt < TYPING_THROTTLE_MS) {
            return
        }
        lastTypingSentAt = now
        channel.whisper(TYPING_EVENT, {
            userId: realtimeConfig.user.id,
            name: name || realtimeConfig.user.name,
            avatar: avatar ?? realtimeConfig.user.avatar ?? null,
        })
    }

    function stopTyping() {
        if (!channel || !realtimeConfig?.user?.id) {
            return
        }
        lastTypingSentAt = 0
        channel.whisper(TYPING_EVENT, {
            userId: realtimeConfig.user.id,
            stopped: true,
        })
    }

    onBeforeUnmount(() => {
        for (const timer of expiryTimers.values()) {
            clearTimeout(timer)
        }
        expiryTimers.clear()
        if (echo && realtimeConfig?.channel) {
            echo.leave(realtimeConfig.channel)
            if (realtimeConfig.user?.id) {
                echo.leave(`${realtimeConfig.channel}.user.${realtimeConfig.user.id}`)
            }
        }
        privateChannel = null
        echo?.disconnect()
    })

    return {
        connected,
        connectionError,
        activeUsers,
        typingUsers,
        sendTyping,
        stopTyping,
    }
}

function dedupeUsers(users) {
    const map = new Map()
    for (const user of users ?? []) {
        if (user?.id != null) {
            map.set(user.id, user)
        }
    }
    return [...map.values()]
}
