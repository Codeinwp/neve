import { test, expect, Page } from '@playwright/test';
import { setCustomizeSettings } from '../../../utils';

type Slots = Record<string, { id: string }[]>;
type Layout = Record<string, Record<string, Slots>>;
type CustomizeWindow = Window & {
	wp: {
		customize: (id: string) => {
			get: () => string;
			set: (value: number) => void;
		};
	};
};

const LAYOUT = 'hfg_footer_layout_v2';
const COLUMNS = 'hfg_footer_layout_main_columns_number';

const emptyRow = (): Slots => ({
	left: [],
	'c-left': [],
	center: [],
	'c-right': [],
	right: [],
});

const rows = (main: Partial<Slots>): Record<string, Slots> => ({
	top: emptyRow(),
	main: { ...emptyRow(), ...main },
	bottom: emptyRow(),
});

const mainRow = async (page: Page, device: string): Promise<Slots> => {
	const layout = await page.evaluate(
		(id) => (window as unknown as CustomizeWindow).wp.customize(id).get(),
		LAYOUT
	);
	return (JSON.parse(layout) as Layout)[device].main;
};

test.describe('Footer columns', function () {
	test('Keeps the components of both devices when the count drops', async ({
		page,
		request,
		baseURL,
	}) => {
		await setCustomizeSettings(
			'hfgFooterColumns',
			{
				[LAYOUT]: JSON.stringify({
					desktop: rows({ 'c-right': [{ id: 'footer_copyright' }] }),
					mobile: rows({
						center: [{ id: 'footer_copyright' }],
						right: [{ id: 'footer-menu' }],
					}),
				}),
				[COLUMNS]: 5,
			},
			{ request, baseURL }
		);
		await page.goto('/wp-admin/customize.php?test_name=hfgFooterColumns');
		await page.click('#accordion-panel-hfg_footer h3');

		const row = page.locator('.columns-builder .row.main');
		await expect(row.locator('.column-slots-wrap.col-5')).toBeVisible();

		await page.evaluate(
			(id) =>
				(window as unknown as CustomizeWindow).wp.customize(id).set(3),
			COLUMNS
		);

		await expect(row.locator('.column-slots-wrap.col-3')).toBeVisible();
		expect(await mainRow(page, 'desktop')).toEqual({
			...emptyRow(),
			center: [{ id: 'footer_copyright' }],
		});
		expect(await mainRow(page, 'mobile')).toEqual({
			...emptyRow(),
			center: [{ id: 'footer_copyright' }, { id: 'footer-menu' }],
		});
	});
});
