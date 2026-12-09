import { mount } from '@vue/test-utils'
import { describe, expect, test } from 'vitest'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import ErrorAlert from '@/components/common/ErrorAlert.vue'

const vuetify = createVuetify({ components, directives })

describe('Componente ErrorAlert', () => {
  test('no renderiza contenido cuando error es nulo', () => {
    const wrapper = mount(ErrorAlert, {
      global: { plugins: [vuetify] },
      props: {
        error: null,
      },
    })

    expect(wrapper.find('.v-alert').exists()).toBe(false)
  })

  test('muestra información de cuenta regresiva y estado en cola cuando recibe error 429', () => {
    const wrapper = mount(ErrorAlert, {
      global: { plugins: [vuetify] },
      props: {
        error: {
          status: 429,
          code: 'RATE_LIMIT_EXCEEDED',
          message: 'Se alcanzó el límite de 10 peticiones por minuto.',
          details: null,
          meta: { retry_after: 42, queued: true, competition_code: 'PD' },
          retryAfter: 42,
          queued: true,
          competitionCode: 'PD',
        },
      },
    })

    expect(wrapper.text()).toContain('Se alcanzó el límite de 10 peticiones por minuto.')
    expect(wrapper.text()).toContain('42')
    expect(wrapper.text()).toContain('cola')
  })

  test('muestra mensaje claro para errores 403 o indisponibilidad 503', () => {
    const wrapper = mount(ErrorAlert, {
      global: { plugins: [vuetify] },
      props: {
        error: {
          status: 403,
          code: 'FORBIDDEN',
          message: 'No tienes permiso para importar esta competición.',
          details: null,
          meta: {},
          retryAfter: 0,
          queued: false,
        },
      },
    })

    expect(wrapper.text()).toContain('No tienes permiso para importar esta competición.')
  })
})
