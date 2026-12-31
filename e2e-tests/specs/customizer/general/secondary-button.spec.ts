import { test, expect, APIRequestContext, Page } from '@playwright/test';
import { setCustomizeSettings } from '../../../utils';

type ButtonStyle = Record<
	'fontSize' | 'fontWeight' | 'textTransform' | 'padding',
	string
>;

const SHARED_TYPOGRAPHY = {
	neve_button_typeface: {
		fontSize: {
			mobile: 15,
			tablet: 15,
			desktop: 15,
			suffix: { mobile: 'px', tablet: 'px', desktop: 'px' },
		},
		fontWeight: '600',
		textTransform: 'capitalize',
	},
	neve_secondary_button_appearance: { type: 'fill' },
};

const button = (style: string): string =>
	`<!-- wp:button {"className":"is-style-${style}"} --><div class="wp-block-button is-style-${style}"><a class="wp-block-button__link wp-element-button" href="#">Read more</a></div><!-- /wp:button -->`;

/**
 * Create a page with a primary and a secondary button.
 *
 * @param {APIRequestContext} request Playwright request context.
 */
const createButtonsPage = async (
	request: APIRequestContext
): Promise<{ id: number; link: string }> => {
	const response = await request.post('/wp-json/wp/v2/pages', {
		data: {
			title: 'Secondary button styles',
			status: 'publish',
			content: `<!-- wp:buttons --><div class="wp-block-buttons">${button(
				'primary'
			)}${button('secondary')}</div><!-- /wp:buttons -->`,
		},
	});
	expect(response.ok()).toBeTruthy();

	return response.json();
};

/**
 * Read the rendered style of a button.
 *
 * @param {Page}   page  Playwright page.
 * @param {string} style Button block style.
 */
const getStyle = (page: Page, style: string): Promise<ButtonStyle> =>
	page
		.locator(`.entry-content .is-style-${style} .wp-block-button__link`)
		.evaluate((element) => {
			const { fontSize, fontWeight, textTransform, padding } =
				window.getComputedStyle(element);
			return { fontSize, fontWeight, textTransform, padding };
		});

test.describe('Secondary button styles', () => {
	let pageId = 0;

	test.afterEach(async ({ request }) => {
		await request.delete(`/wp-json/wp/v2/pages/${pageId}?force=true`);
	});

	test('change the secondary button without changing the primary button', async ({
		page,
		request,
		baseURL,
	}) => {
		const { id, link } = await createButtonsPage(request);
		pageId = id;

		await setCustomizeSettings('secondaryButtonShared', SHARED_TYPOGRAPHY, {
			request,
			baseURL,
		});
		await page.goto(`${link}?test_name=secondaryButtonShared`);
		const primary = await getStyle(page, 'primary');
		const shared = await getStyle(page, 'secondary');
		expect(shared).toEqual({
			fontSize: '15px',
			fontWeight: '600',
			textTransform: 'capitalize',
			padding: '13px 15px',
		});

		await setCustomizeSettings(
			'secondaryButtonCustom',
			{
				...SHARED_TYPOGRAPHY,
				neve_secondary_button_custom_typeface: {
					fontSize: { mobile: 24, tablet: 24, desktop: 24 },
					fontWeight: '300',
					textTransform: 'uppercase',
				},
				neve_secondary_button_custom_padding: {
					desktop: { left: 40, right: 40 },
				},
			},
			{ request, baseURL }
		);
		await page.goto(`${link}?test_name=secondaryButtonCustom`);

		expect(await getStyle(page, 'primary')).toEqual(primary);
		expect(await getStyle(page, 'secondary')).toEqual({
			fontSize: '24px',
			fontWeight: '300',
			textTransform: 'uppercase',
			padding: '13px 40px',
		});
	});

	test('keep the shared size on a device without a secondary size', async ({
		page,
		request,
		baseURL,
	}) => {
		const { id, link } = await createButtonsPage(request);
		pageId = id;

		await setCustomizeSettings(
			'secondaryButtonSparse',
			{
				...SHARED_TYPOGRAPHY,
				neve_secondary_button_custom_typeface: {
					fontSize: { mobile: 24, desktop: 30 },
				},
			},
			{ request, baseURL }
		);
		await page.goto(`${link}?test_name=secondaryButtonSparse`);

		for (const [width, fontSize] of [
			[400, '24px'],
			[800, '15px'],
			[1280, '30px'],
		] as const) {
			await page.setViewportSize({ width, height: 800 });
			// The button's font size may be animated.
			await expect
				.poll(async () => (await getStyle(page, 'secondary')).fontSize)
				.toBe(fontSize);
		}
	});
});
