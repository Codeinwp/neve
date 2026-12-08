import { test, expect, Page } from '@playwright/test';

const licenseKey = 'synthetic-license-key';
const endpoint = '**/wp-json/neve_pro/v1/toggle_license';

const openLicenseCard = async (
	page: Page,
	valid = 'valid',
	whiteLabel: false | { hideLicense: boolean } = false
) => {
	await page.route(
		'**/wp-admin/admin.php?page=neve-welcome',
		async (route) => {
			const response = await route.fetch();
			const body = (await response.text()).replace(
				/var neveDash = (.*);/,
				(_, serialized) => {
					const data = JSON.parse(serialized);
					Object.assign(data, {
						pro: true,
						proApi: new URL(
							'/wp-json/neve_pro/v1',
							route.request().url()
						).href,
						whiteLabel,
						license: { key: licenseKey, valid, tier: 3 },
					});
					return `var neveDash = ${JSON.stringify(data)};`;
				}
			);
			await route.fulfill({ response, body });
		}
	);
	await page.goto('wp-admin/admin.php?page=neve-welcome');
};

test.describe('Dashboard license recovery', () => {
	for (const whiteLabel of [false, { hideLicense: false }] as const) {
		test(`failed deactivation permits retry with white label ${!!whiteLabel}`, async ({
			page,
		}) => {
			const requests: { key: string; action: string }[] = [];
			await page.route(endpoint, async (route) => {
				requests.push(route.request().postDataJSON());
				await route.fulfill({
					json: { success: false, message: 'Deactivation failed' },
				});
			});
			await openLicenseCard(page, 'valid', whiteLabel);
			const deactivate = page
				.locator('form:has(#license-field)')
				.getByRole('button', {
					name: 'Deactivate',
					exact: true,
				});
			await deactivate.click();
			await expect(
				page.getByText('Deactivation failed', { exact: true })
			).toBeVisible();
			await expect(deactivate).toBeEnabled();
			await expect(page.locator('#license-field')).toHaveValue(/e-key$/);
			await expect(page.locator('#license-field')).toBeDisabled();
			await deactivate.click();
			await expect.poll(() => requests.length).toBe(2);
			expect(requests).toEqual([
				{ key: licenseKey, action: 'deactivate' },
				{ key: licenseKey, action: 'deactivate' },
			]);
		});
	}

	test('successful deactivation permits a replacement key', async ({
		page,
	}) => {
		await page.route(endpoint, (route) =>
			route.fulfill({
				json: {
					success: true,
					message: 'Deactivated',
					license: { key: '', valid: false, tier: -1 },
				},
			})
		);
		await openLicenseCard(page);
		await page
			.locator('form:has(#license-field)')
			.getByRole('button', { name: 'Deactivate', exact: true })
			.click();
		await expect(page.locator('#license-field')).toBeEnabled();
		await expect(page.locator('#license-field')).toHaveValue('');
		await page.locator('#license-field').fill('replacement-key');
		await expect(
			page
				.locator('form:has(#license-field)')
				.getByRole('button', { name: 'Activate', exact: true })
		).toBeEnabled();
	});

	test('failed activation keeps the entered key editable', async ({
		page,
	}) => {
		await page.route(endpoint, (route) =>
			route.fulfill({
				json: { success: false, message: 'Activation failed' },
			})
		);
		await openLicenseCard(page, 'expired', { hideLicense: true });
		await page
			.locator('form:has(#license-field)')
			.getByRole('button', { name: 'Activate', exact: true })
			.click();
		await expect(
			page.getByText('Activation failed', { exact: true })
		).toBeVisible();
		await expect(page.locator('#license-field')).toBeEnabled();
		await expect(page.locator('#license-field')).toHaveValue(licenseKey);
		await expect(
			page
				.locator('form:has(#license-field)')
				.getByRole('button', { name: 'Activate', exact: true })
		).toBeEnabled();
	});

	test('successful activation keeps the key and displays its plan', async ({
		page,
	}) => {
		await page.route(endpoint, (route) =>
			route.fulfill({
				json: {
					success: true,
					message: 'Activated.',
					license: { key: licenseKey, valid: 'valid', tier: 3 },
				},
			})
		);
		await openLicenseCard(page, 'expired');
		await page
			.locator('form:has(#license-field)')
			.getByRole('button', { name: 'Activate', exact: true })
			.click();
		await expect(page.locator('#license-field')).toBeDisabled();
		await expect(page.locator('#license-field')).toHaveValue(/e-key$/);
		await expect(page.getByText('Agency', { exact: true })).toBeVisible();
		await expect(page.getByText('Valid', { exact: true })).toBeVisible();
		await expect(
			page
				.locator('form:has(#license-field)')
				.getByRole('button', { name: 'Deactivate', exact: true })
		).toBeEnabled();
	});
	for (const editedKey of ['', 'different-license-value']) {
		test(`pending activation restores its submitted key after editing to ${
			editedKey || 'empty'
		}`, async ({ page }) => {
			let releaseResponse!: () => void;
			const responseReady = new Promise<void>((resolve) => {
				releaseResponse = resolve;
			});
			await page.route(endpoint, async (route) => {
				await responseReady;
				await route.fulfill({
					json: {
						success: true,
						message: 'Activated.',
						license: { key: licenseKey, valid: 'valid', tier: 3 },
					},
				});
			});
			await openLicenseCard(page, 'expired');
			await page
				.locator('form:has(#license-field)')
				.getByRole('button', { name: 'Activate', exact: true })
				.click();
			await page.locator('#license-field').fill(editedKey);
			releaseResponse();
			await expect(
				page
					.locator('form:has(#license-field)')
					.getByRole('button', { name: 'Deactivate', exact: true })
			).toBeEnabled();
			await expect(page.locator('#license-field')).toHaveValue(/e-key$/);
		});
	}
});
