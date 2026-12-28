<?php
/**
 * QA only: adds strings to test the translation check (issue #4744). Not loaded anywhere. Do not merge.
 *
 * @package Neve
 */

// Close to the existing "Take Your Site to the Next Level", so the model should suggest a match.
esc_html__( 'Take your website to the next level', 'neve' );
// New wording with no close match.
esc_html__( 'Show a back-to-top button on long pages', 'neve' );
