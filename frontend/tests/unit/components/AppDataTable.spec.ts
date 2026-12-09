import { mount } from '@vue/test-utils'
import { describe, expect, test } from 'vitest'
import { createVuetify } from 'vuetify'
import * as components from 'vuetify/components'
import * as directives from 'vuetify/directives'
import AppDataTable from '@/components/common/AppDataTable.vue'

const vuetify = createVuetify({ components, directives })

describe('Componente AppDataTable', () => {
  const headers = [
    { title: 'Código', key: 'code' },
    { title: 'Nombre', key: 'name' },
  ]

  test('muestra indicador de carga cuando loading es verdadero', () => {
    const wrapper = mount(AppDataTable, {
      global: { plugins: [vuetify] },
      props: {
        headers,
        items: [],
        loading: true,
        page: 1,
        perPage: 15,
        total: 0,
      },
    })

    expect(wrapper.find('[data-testid="table-loading"]').exists()).toBe(true)
  })

  test('muestra el estado vacío cuando no hay elementos ni carga activa', () => {
    const wrapper = mount(AppDataTable, {
      global: { plugins: [vuetify] },
      props: {
        headers,
        items: [],
        loading: false,
        emptyTitle: 'Sin competiciones guardadas',
        emptyDescription: 'Importa una liga para comenzar.',
        page: 1,
        perPage: 15,
        total: 0,
      },
    })

    expect(wrapper.text()).toContain('Sin competiciones guardadas')
    expect(wrapper.text()).toContain('Importa una liga para comenzar.')
  })

  test('renderiza filas y emite actualización de página cuando existen datos', async () => {
    const wrapper = mount(AppDataTable, {
      global: { plugins: [vuetify] },
      props: {
        headers,
        items: [
          { id: 1, code: 'PL', name: 'Premier League' },
          { id: 2, code: 'PD', name: 'Primera Division' },
        ],
        loading: false,
        page: 1,
        perPage: 15,
        total: 30,
      },
    })

    expect(wrapper.text()).toContain('Premier League')
    expect(wrapper.text()).toContain('Primera Division')
    expect(wrapper.find('[data-testid="table-loading"]').exists()).toBe(false)

    const pagination = wrapper.findComponent({ name: 'VPagination' })
    expect(pagination.exists()).toBe(true)
    await pagination.vm.$emit('update:modelValue', 2)

    expect(wrapper.emitted('update:page')).toEqual([[2]])
  })
})
