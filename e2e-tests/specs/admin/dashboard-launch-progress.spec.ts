import { test, expect, Page } from '@playwright/test';

const endpoint = '**/nv/v1/dashboard/launch-progress*';
const emptyProgress = {
	identity: [false, false, false, false],
	content: [false, false, false, false],
	performance: [false, false, false, false],
};

const openProgress = async (page: Page) => {
	await page.route(
		'**/wp-admin/admin.php?page=neve-welcome*',
		async (route) => {
			const response = await route.fetch();
			const body = (await response.text()).replace(
				/var neveDash = (.*);/,
				(_, serialized) => {
					const data = JSON.parse(serialized);
					data.showLaunchProgress = true;
					data.launchProgress = {
						autoDetected: {},
						savedProgress: emptyProgress,
					};
					return `var neveDash = ${JSON.stringify(data)};`;
				}
			);
			await route.fulfill({ response, body });
		}
	);
	await page.goto('wp-admin/admin.php?page=neve-welcome#launch-progress');
};

const reopenProgress = async (page: Page) => {
	await page.getByRole('link', { name: 'Welcome', exact: true }).click();
	await page
		.getByRole('link', { name: 'Launch Progress', exact: true })
		.click();
};

test.describe('Dashboard launch progress saves', () => {
	test('failed progress is not restored when reopening the tab', async ({
		page,
	}) => {
		await page.route(endpoint, (route) =>
			route.fulfill({
				status: 500,
				json: { success: false, message: 'Save failed' },
			})
		);
		await openProgress(page);
		await page.getByRole('checkbox').first().click();
		await expect(page.getByRole('alert')).toContainText(
			'Unable to save progress'
		);
		await reopenProgress(page);
		await expect(page.getByRole('checkbox').first()).toHaveAttribute(
			'aria-checked',
			'false'
		);
	});

	test('failed progress can be retried and then survives reopening', async ({
		page,
	}) => {
		let attempts = 0;
		await page.route(endpoint, (route) => {
			attempts++;
			return route.fulfill({
				status: attempts === 1 ? 500 : 200,
				json: { success: attempts !== 1 },
			});
		});
		await openProgress(page);
		await page.getByRole('checkbox').first().click();
		await expect(page.getByRole('alert')).toBeVisible();
		await page.getByRole('button', { name: 'Retry', exact: true }).click();
		await expect(page.getByRole('alert')).toHaveCount(0);
		await expect(page.getByRole('checkbox').first()).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		await reopenProgress(page);
		await expect(page.getByRole('checkbox').first()).toHaveAttribute(
			'aria-checked',
			'true'
		);
		expect(attempts).toBe(2);
	});

	test('reopening during a save cannot post an older snapshot', async ({
		page,
	}) => {
		let releaseResponse!: () => void;
		const responseReady = new Promise<void>((resolve) => {
			releaseResponse = resolve;
		});
		const snapshots: typeof emptyProgress[] = [];
		await page.route(endpoint, async (route) => {
			snapshots.push(route.request().postDataJSON().progress);
			await responseReady;
			await route.fulfill({ json: { success: true } });
		});
		await openProgress(page);
		await page.getByRole('checkbox').first().click();
		await expect.poll(() => snapshots.length).toBe(1);
		try {
			await reopenProgress(page);
			await expect(page.getByRole('checkbox').first()).toHaveAttribute(
				'aria-checked',
				'false'
			);
			await expect(page.getByRole('checkbox').first()).toHaveAttribute(
				'aria-disabled',
				'true'
			);
			await expect(page.getByRole('checkbox').first()).toHaveCSS(
				'cursor',
				'not-allowed'
			);
			await expect(
				page.getByRole('checkbox').first().locator('..')
			).toHaveCSS('opacity', '0.5');
			await expect(
				page.getByRole('checkbox').first().locator('..')
			).toHaveCSS('cursor', 'not-allowed');
			// Confirm that reopening posts no second save while the first is pending.
			await page.waitForTimeout(700);
			expect(snapshots).toHaveLength(1);
		} finally {
			releaseResponse();
		}
		await expect(page.getByRole('checkbox').first()).toHaveAttribute(
			'aria-checked',
			'true'
		);
		await expect(page.getByRole('checkbox').first()).toHaveAttribute(
			'aria-disabled',
			'false'
		);
		await expect(page.getByRole('checkbox').first()).toHaveCSS(
			'cursor',
			'pointer'
		);
		await expect(
			page.getByRole('checkbox').first().locator('..')
		).toHaveCSS('opacity', '1');
		await expect(
			page.getByRole('checkbox').first().locator('..')
		).toHaveCSS('cursor', 'pointer');
		await page.getByRole('checkbox').nth(1).click();
		await expect.poll(() => snapshots.length).toBe(2);
		expect(snapshots[1].identity.slice(0, 2)).toEqual([true, true]);
	});
});
