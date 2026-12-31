import { test, expect } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';
import {
	INNER,
	cover,
	createContent,
	deleteCreatedContent,
	expectSameBox,
	getBox,
	getContentBox,
} from '../../aligned-blocks';

const HTML = { id: 'custom_html' };
const EMPTY_ROW = {
	left: [],
	'c-left': [],
	center: [],
	'c-right': [],
	right: [],
};
const HEADER_SETTINGS = {
	neve_migrated_builders: true,
	custom_html_content: cover('full'),
	hfg_header_layout_v2: JSON.stringify({
		desktop: {
			top: EMPTY_ROW,
			main: { ...EMPTY_ROW, center: [HTML] },
			bottom: EMPTY_ROW,
		},
		mobile: {
			top: EMPTY_ROW,
			main: { ...EMPTY_ROW, right: [{ id: 'nav-icon' }] },
			bottom: EMPTY_ROW,
			sidebar: [HTML],
		},
	}),
	neve_container_width: JSON.stringify({
		mobile: 400,
		tablet: 600,
		desktop: 1000,
	}),
};

test.describe('Aligned block content in the header', () => {
	test.afterEach(async ({ request }) => {
		await deleteCreatedContent(request);
	});

	for (const behaviour of ['full_canvas', 'dropdown']) {
		test(`lines up with the ${behaviour} mobile menu`, async ({
			page,
			request,
			baseURL,
		}) => {
			const testName = `alignedSidebar-${behaviour.replace('_', '-')}`;
			await page.setViewportSize({ width: 800, height: 900 });
			await setCustomizeSettings(
				testName,
				{
					...HEADER_SETTINGS,
					hfg_header_layout_sidebar_layout: behaviour,
				},
				{ request, baseURL }
			);
			const link = await createContent(
				request,
				'pages',
				`Cover ${behaviour}`,
				cover('full')
			);
			await page.goto(`${link}?test_name=${testName}`);
			await page.getByRole('button', { name: 'Navigation Menu' }).click();
			await expect(
				page.locator('#header-menu-sidebar-inner')
			).toBeVisible();

			const menu = await getContentBox(
				page,
				'#header-menu-sidebar-inner'
			);
			expect(menu.width).toBe(570);
			expectSameBox(
				await getBox(
					page,
					'#header-menu-sidebar-inner .wp-block-cover',
					INNER
				),
				menu
			);
		});
	}

	for (const [layout, advanced] of [
		['layout-full-contained', 1],
		['layout-full-contained', 0],
		['layout-fullwidth', 1],
		['layout-fullwidth', 0],
	] as const) {
		test(`follows a ${layout} header row with Advanced Layout ${
			advanced ? 'on' : 'off'
		}`, async ({ page, request, baseURL }) => {
			const testName = `alignedRow-${layout}-${advanced}`;
			await page.setViewportSize({ width: 1400, height: 900 });
			await setCustomizeSettings(
				testName,
				{
					...HEADER_SETTINGS,
					hfg_header_layout_main_layout: layout,
					neve_advanced_layout_options: advanced,
				},
				{ request, baseURL }
			);
			const link = await createContent(
				request,
				'pages',
				`Cover ${layout}`,
				cover('full')
			);
			await page.goto(`${link}?test_name=${testName}`);

			const row = await getContentBox(
				page,
				'.header-main.hide-on-mobile .container'
			);
			const inner = await getBox(
				page,
				'.header-main.hide-on-mobile .wp-block-cover',
				INNER
			);
			if (layout === 'layout-fullwidth') {
				expect(inner.width).toBeGreaterThanOrEqual(row.width);
			} else {
				expect(row.width).toBe(970);
				expectSameBox(inner, row);
			}
		});
	}
});
