import { createApp } from 'vue'
import Conversation from './components/conversation/Conversation.vue'

const element = document.getElementById('conversation')

if (element) {
    const {
        api,
        target,
        style,
        speakers,
        closed,
        canManage,
        participants,
        participantsStore,
        mentionUrl,
        locationSearchUrl,
        realtime,
        maxLength,
        title,
        send,
        trans,
    } = element.dataset

    createApp(Conversation, {
        api,
        target,
        style,
        speakers: JSON.parse(speakers),
        closed: closed === '1',
        canManage: canManage === '1',
        participants,
        participantsStore,
        mentionUrl,
        locationSearchUrl,
        realtime: realtime ? JSON.parse(realtime) : null,
        maxLength: Number(maxLength) || 4000,
        title,
        send,
        trans: JSON.parse(trans),
    }).mount(element)
}
