import { expect, APIRequestContext, Frame, Page } from '@playwright/test';

type ContentType = 'pages' | 'posts' | 'product';
export type Device = 'desktop' | 'tablet' | 'mobile';
type Box = { left: number; width: number };
type CustomizeWindow = Window & {
	wp: {
		customize: {
			(id: string): { set: (value: number | string) => void };
			previewedDevice: (device: Device) => void;
			previewer: {
				deferred: { active: { state: () => string } };
			};
		};
	};
};

// Wide enough for both alignments to exceed the content width.
export const VIEWPORT = { width: 1920, height: 1080 };
export const COLUMN_PADDING = 15;
export const INNER = ':scope > [class*="__inner-container"]';

export const cover = (align: 'full' | 'wide', position = ''): string => {
	const attribute = position ? `"contentPosition":"${position}",` : '';
	const className = position
		? ` has-custom-content-position is-position-${position.replace(
				' ',
				'-'
		  )}`
		: '';
	return `<!-- wp:cover {"customOverlayColor":"#222222","isUserOverlayColor":true,${attribute}"align":"${align}"} -->
<div class="wp-block-cover align${align}${className}"><span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#222222"></span><div class="wp-block-cover__inner-container"><!-- wp:paragraph -->
<p>Cover content</p>
<!-- /wp:paragraph --></div></div>
<!-- /wp:cover -->`;
};

const group = (align: 'full' | 'wide'): string =>
	`<!-- wp:group {"align":"${align}"} -->
<div class="wp-block-group align${align}"><!-- wp:paragraph -->
<p>Group content</p>
<!-- /wp:paragraph --></div>
<!-- /wp:group -->`;

export const CONTENT = `<!-- wp:paragraph {"className":"plain-text"} -->
<p class="plain-text">Page content</p>
<!-- /wp:paragraph -->
${cover('full')}
${cover('wide')}
${group('full')}
${group('wide')}`;

const createdPaths: string[] = [];

export const createContent = async (
	request: APIRequestContext,
	type: ContentType,
	title: string,
	content: string,
	meta: Record<string, string | number> = {},
	fields: Record<string, boolean> = {}
): Promise<string> => {
	const response = await request.post(`/wp-json/wp/v2/${type}`, {
		data: {
			title,
			status: 'publish',
			content,
			...fields,
			meta: {
				neve_meta_sidebar: 'full-width',
				neve_meta_container: 'contained',
				...meta,
			},
		},
	});
	expect(response.ok()).toBeTruthy();

	const { id, link }: { id: number; link: string } = await response.json();
	createdPaths.push(`/wp-json/wp/v2/${type}/${id}`);
	return link;
};

export const getBox = (
	page: Page | Frame,
	selector: string,
	inner = ''
): Promise<Box> =>
	page.locator(selector).evaluate((element, innerSelector) => {
		const target = innerSelector
			? element.querySelector(innerSelector)
			: element;
		if (!target) {
			throw new Error(`Missing ${innerSelector}`);
		}
		const { left, width } = target.getBoundingClientRect();
		return { left, width };
	}, inner);

export const expectSameBox = (actual: Box, expected: Box): void => {
	expect(Math.abs(actual.left - expected.left)).toBeLessThanOrEqual(1);
	expect(Math.abs(actual.width - expected.width)).toBeLessThanOrEqual(1);
};

/**
 * Get the area of a column without its side padding.
 *
 * @param {Page|Frame} page     Page or preview frame.
 * @param {string}     selector Column selector.
 */
export const getContentBox = async (
	page: Page | Frame,
	selector: string
): Promise<Box> => {
	const { left, width } = await getBox(page, selector);
	return {
		left: left + COLUMN_PADDING,
		width: width - 2 * COLUMN_PADDING,
	};
};

export const deleteCreatedContent = async (
	request: APIRequestContext
): Promise<void> => {
	for (const path of createdPaths.splice(0)) {
		await request.delete(`${path}?force=true`);
	}
};

/**
 * Open a URL in the Customizer and return its preview frame.
 *
 * @param {Page}   page     Playwright page.
 * @param {string} url      URL to preview.
 * @param {string} testName Name of the stored settings to load.
 */
export const openPreview = async (
	page: Page,
	url: string,
	testName = ''
): Promise<Frame> => {
	const query = new URLSearchParams({ url, test_name: testName });
	await page.goto(`/wp-admin/customize.php?${query}`);
	await page.waitForFunction(
		() =>
			(
				window as unknown as CustomizeWindow
			).wp?.customize?.previewer?.deferred.active.state() === 'resolved'
	);
	const iframe = await page
		.locator('#customize-preview iframe')
		.last()
		.elementHandle();
	const preview = await iframe?.contentFrame();
	if (!preview) {
		throw new Error('Missing preview frame');
	}
	return preview;
};

export const setSetting = (
	page: Page,
	id: string,
	value: number | string
): Promise<void> =>
	page.evaluate(
		([settingId, settingValue]) =>
			(window as unknown as CustomizeWindow).wp
				.customize(settingId as string)
				.set(settingValue),
		[id, value]
	);

export const previewDevice = (page: Page, device: Device): Promise<void> =>
	page.evaluate(
		(name) =>
			(window as unknown as CustomizeWindow).wp.customize.previewedDevice(
				name
			),
		device
	);
