// Regression test for issue #4756: page comments sit inside .nv-content-wrap,
// so the top-level comments list must not inherit the content list padding.
// Run: node tests/js/comments-page-padding.test.mjs
import { strict as assert } from 'assert';
import { fileURLToPath } from 'url';
import * as sass from 'sass';

const styleEntry = fileURLToPath(new URL('../../assets/scss/style.scss', import.meta.url));
const css = sass.compile(styleEntry, {
	style: 'expanded',
	silenceDeprecations: ['import', 'slash-div', 'global-builtin'],
}).css;

function ruleBody(selector) {
	const escaped = selector.replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
	const match = css.match(new RegExp(`(?:^|\\n)${escaped}\\s*\\{([^}]*)\\}`));
	assert.ok(match, `missing CSS rule: ${selector}`);
	return match[1];
}

const globalListRule = css.indexOf('padding-left: var(--listpad, 0);');
const commentsListRule = css.indexOf('.nv-comments-list {');
assert.ok(globalListRule !== -1, 'global ul/ol list padding rule is missing');
assert.ok(commentsListRule !== -1, '.nv-comments-list rule is missing');
assert.ok(
	commentsListRule > globalListRule,
	'.nv-comments-list reset must come after the global list padding rule to win the cascade'
);

const commentsList = ruleBody('.nv-comments-list');
assert.match(
	commentsList,
	/(?:^|\n)\s*padding-left:\s*0;/,
	'top-level .nv-comments-list must reset inherited padding-left to 0'
);

const children = ruleBody('.nv-comments-list .children');
assert.match(
	children,
	/padding-left:\s*15px;/,
	'threaded reply indentation (.nv-comments-list .children) must stay 15px'
);

assert.match(
	ruleBody('.nv-content-wrap,\n.excerpt-wrap'),
	/--listpad:\s*20px;/,
	'content wrapper list padding for regular content lists must remain 20px'
);

console.log('comments-page-padding: all assertions passed');
