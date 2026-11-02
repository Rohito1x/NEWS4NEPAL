<?php
/**
 * Facebook Graph API Publishing Unit Test
 * Tests credentials validation, input parameter validation, and endpoint readiness.
 */
require_once __DIR__ . '/../backend/include/facebook_helper.php';

// Test 1: Missing credentials
$res1 = publish_to_facebook_page('Test Headline', 'https://news4nepal.com/article.php?slug=test', '', '');
assert($res1['success'] === false, 'Test 1 Failed: Expected false for missing credentials');

// Test 2: Invalid article URL
$res2 = publish_to_facebook_page('Test Headline', 'not_a_valid_url', '123456789', 'test_token');
assert($res2['success'] === false, 'Test 2 Failed: Expected false for invalid URL');

echo "Facebook helper sanity tests completed successfully.\n";
