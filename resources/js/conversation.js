import { createApp } from 'vue'
import Conversation from './components/conversation/Conversation.vue'

const element = document.getElementById('conversation')

if (element) {
    const {
        api,
        title,
        storageKey,
        exportUrl,
        target,
        style,
        speakers,
        whisperTargets,
        closed,
        canManage,
        participants,
        participantsStore,
        mentionUrl,
        locationSearchUrl,
        realtime,
        maxLength,
        send,
        trans,
    } = element.dataset

    createApp(Conversation, {
        api,
        title,
        storageKey,
        exportUrl,
        target,
        style,
        speakers: JSON.parse(speakers),
        whisperTargets: whisperTargets ? JSON.parse(whisperTargets) : [],
        closed: closed === '1',
        canManage: canManage === '1',
        participants,
        participantsStore,
        mentionUrl,
        locationSearchUrl,
        realtime: realtime ? JSON.parse(realtime) : null,
        maxLength: Number(maxLength) || 4000,
        send,
        trans: JSON.parse(trans),
    }).mount(element)
}
