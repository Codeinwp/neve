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
});
