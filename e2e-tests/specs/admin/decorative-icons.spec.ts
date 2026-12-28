import { test, expect } from "@playwright/test";

test.describe("Decorative admin icons", () => {
	test("dashboard icons are hidden and their controls keep their names", async ({
		page,
	}) => {
		await page.goto("wp-admin/admin.php?page=neve-welcome");

		const controls = [
			page.getByRole("link", { name: /^Documentation/ }).first(),
			page.getByRole("button", { name: "Changelog", exact: true }).first(),
		];
		for (const control of controls) {
			await expect(control).toBeVisible();
		}

		await expect(page.locator("svg.lucide").first()).toBeVisible();
		await expect(
			page.locator('svg.lucide:not([aria-hidden="true"])')
		).toHaveCount(0);
	});

	test("Customizer visibility toggle icons are hidden", async ({ page }) => {
		await page.goto("wp-admin/customize.php");
		await page.waitForFunction(() =>
			// @ts-ignore
			window.wp?.customize?.control?.("neve_post_content_ordering")
		);
		await page.evaluate(() =>
			// @ts-ignore
			window.wp.customize.control("neve_post_content_ordering").focus()
		);

		const toggles = page
			.locator("#customize-control-neve_post_content_ordering")
			.getByRole("button", { name: "Toggle Visibility" });
		const visibleIcon = toggles.locator("svg.lucide-eye").first();
		const hiddenIcon = toggles.locator("svg.lucide-eye-off").first();

		await expect(visibleIcon).toHaveAttribute("aria-hidden", "true");
		await visibleIcon.click();
		await expect(hiddenIcon).toHaveAttribute("aria-hidden", "true");
	});

	test("Customizer icon picker hides its icons and names its buttons", async ({
		page,
	}) => {
		await page.goto("wp-admin/customize.php");
		await page.waitForFunction(() =>
			// @ts-ignore
			window.wp?.customize?.control?.("neve_blog_post_meta_fields")
		);
		// Only Neve Pro registers a repeater with an icon field.
		await page.evaluate(() => {
			// @ts-ignore
			const api = window.wp.customize;
			const id = "icon_picker_test";
			api.create(id, id, JSON.stringify([{ icon: "facebook" }]), {
				transport: "postMessage",
				previewer: api.previewer,
			});
			const control = new api.controlConstructor.neve_repeater_control(id, {
				type: "neve_repeater_control",
				section: "title_tagline",
				settings: { default: id },
				label: "Icons",
				fields: { icon: { type: "icon", label: "Icon" } },
				new_item_fields: {},
				components: [],
				allow_new_fields: "yes",
			});
			api.control.add(control);
			control.focus();
		});

		const control = page.locator("#customize-control-icon_picker_test");
		await control.getByRole("button", { name: "Toggle Controls" }).click();

		const preview = control.getByRole("button", {
			name: "Select icon: facebook",
			exact: true,
		});
		await preview.click();

		const picker = control.locator(".icons-container");
		await expect(
			picker.getByRole("button", { name: "instagram", exact: true })
		).toBeVisible();
		await expect(
			picker.locator("button:not([aria-label]), button[aria-label='']")
		).toHaveCount(0);
		await expect(
			control.locator(
				'.icon-control svg:not([aria-hidden="true"][focusable="false"])'
			)
		).toHaveCount(0);

		await picker
			.getByRole("button", { name: "instagram", exact: true })
			.click();
		await expect(
			control.getByRole("button", {
				name: "Select icon: instagram",
				exact: true,
			})
		).toBeVisible();

		await control.getByRole("button", { name: "Clear", exact: true }).click();
		await expect(
			control.getByRole("button", { name: "Select icon", exact: true })
		).toBeVisible();
	});
});
