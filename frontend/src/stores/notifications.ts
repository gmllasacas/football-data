import { ref } from 'vue'
import { defineStore } from 'pinia'

export type NotificationColor = 'success' | 'info' | 'warning' | 'error'

export interface NotificationState {
  visible: boolean
  message: string
  color: NotificationColor
}

export const useNotificationStore = defineStore('notifications', () => {
  const state = ref<NotificationState>({
    visible: false,
    message: '',
    color: 'info',
  })

  function show(message: string, color: NotificationColor = 'info'): void {
    state.value = {
      visible: true,
      message,
      color,
    }
  }

  function hide(): void {
    state.value.visible = false
  }

  return {
    state,
    show,
    hide,
  }
})
