import { test, expect, Page } from '@playwright/test';
import { setCustomizeSettings } from '../../utils';

const MARKUP = `<div class="woocommerce">
	<div class="nv-nav-cart" style="display: block"><div class="widget_shopping_cart_content">
		<p class="woocommerce-mini-cart__buttons buttons"><a href="#" class="button wc-forward">View cart</a></p>
	</div></div>
	<div class="woocommerce-message"><a href="#" class="button wc-forward">View cart</a></div>
	<a href="#" class="added_to_cart wc-forward">View cart</a>
</div>`;

const getFontSizes = (page: Page): Promise<string[]> =>
	page.evaluate((markup) => {
		const wrap = document.createElement('div');
		wrap.innerHTML = markup;
		document.body.append(wrap);

		return [
			'.nv-nav-cart .button',
			'.woocommerce-message .button',
			'.added_to_cart',
		].map(
			(selector) =>
				window.getComputedStyle(
					wrap.querySelector(selector) as HTMLElement
				).fontSize
		);
	}, MARKUP);

test('Secondary button size skips mini cart and notice buttons', async ({
	page,
	request,
	baseURL,
}) => {
	await page.goto('/');
	const [miniCart, notice] = await getFontSizes(page);

	await setCustomizeSettings(
		'secondaryButtonSize',
		{
			neve_secondary_button_custom_typeface: {
				fontSize: { mobile: 31, tablet: 31, desktop: 31 },
			},
		},
		{ request, baseURL }
	);
	await page.goto('/?test_name=secondaryButtonSize');

	expect(await getFontSizes(page)).toEqual([miniCart, notice, '31px']);
});
