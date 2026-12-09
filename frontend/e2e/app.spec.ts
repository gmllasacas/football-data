import { expect, test } from '@playwright/test'

test.describe('Flujos E2E de la plataforma', () => {
  test('admin inicia sesión, importa liga PL, navega por equipos y jugadores y gestiona ACL', async ({ page }) => {
    await page.goto('/login')

    await page.getByLabel('Correo electrónico').fill('admin@football.local')
    await page.getByRole('textbox', { name: 'Contraseña' }).fill('Admin123!')
    await page.getByRole('button', { name: 'Iniciar sesión' }).click()

    await expect(page).toHaveURL(/\/competitions/)
    await expect(page.getByText('Premier League')).toBeVisible()

    const plRow = page.locator('tr', { hasText: 'Premier League' })
    await plRow.getByRole('button', { name: /Importar y ver|Ver detalle/ }).click()

    await expect(page).toHaveURL(/\/competitions\/PL/)
    await expect(page.getByText('Arsenal FC')).toBeVisible()

    await page.getByRole('link', { name: 'Equipos' }).click()
    await expect(page).toHaveURL(/\/teams/)
    await expect(page.getByText('Arsenal FC')).toBeVisible()

    const arsenalRow = page.locator('tr', { hasText: 'Arsenal FC' })
    await arsenalRow.getByRole('button', { name: 'Ver detalle' }).click()
    await expect(page.getByText('Bukayo Saka')).toBeVisible()

    await page.getByRole('link', { name: 'Jugadores' }).click()
    await expect(page).toHaveURL(/\/players/)
    await expect(page.getByText('Bukayo Saka')).toBeVisible()

    await page.getByRole('link', { name: 'Usuarios' }).click()
    await expect(page).toHaveURL(/\/admin\/users/)
    await expect(page.getByText('viewer@football.local')).toBeVisible()

    await page.getByRole('link', { name: 'Roles y Permisos' }).click()
    await expect(page).toHaveURL(/\/admin\/roles/)
    await expect(page.getByText('Solo consulta')).toBeVisible()

    await page.getByRole('button', { name: 'Salir' }).click()
    await expect(page).toHaveURL(/\/login/)
  })

  test('viewer solo consulta en móvil y escritorio y recibe pantalla de permisos insuficientes en rutas admin', async ({ page }) => {
    await page.setViewportSize({ width: 390, height: 844 })
    await page.goto('/login')

    await page.getByLabel('Correo electrónico').fill('viewer@football.local')
    await page.getByRole('textbox', { name: 'Contraseña' }).fill('Viewer123!')
    await page.getByRole('button', { name: 'Iniciar sesión' }).click()

    await expect(page).toHaveURL(/\/competitions/)
    await expect(page.getByRole('button', { name: 'Actualizar catálogo' })).toHaveCount(0)
    await expect(page.getByRole('button', { name: 'Importar código' })).toHaveCount(0)

    await page.goto('/admin/users')
    await expect(page).toHaveURL(/\/forbidden/)
    await expect(page.getByText('Permisos insuficientes')).toBeVisible()
  })
})
