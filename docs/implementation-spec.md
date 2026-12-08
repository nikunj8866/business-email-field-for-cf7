# Business Email Field for Contact Form 7
## Final Implementation Specification — v1.0.0

**Plugin name:** Business Email Field for Contact Form 7  
**Plugin slug:** `business-email-field-for-contact-form-7`  
**Text domain:** `business-email-field-for-contact-form-7`  
**PHP / hook prefix:** `befcf7_`  
**Initial version:** `1.0.0`

---

## 1. Purpose and scope

Build a standalone WordPress plugin that adds a native-style **Business Email** form-tag to Contact Form 7 (CF7).

The field will:

- Render an HTML `<input type="email">`.
- Support CF7's required and optional field syntax.
- Validate submitted email addresses on the server.
- Reject personal and temporary email domains using a predefined blocked list.
- Support global, form-specific, and field-specific domain allow/block rules.
- Let developers customize domain rules and validation messages through documented WordPress hooks.
- Keep the default allowed-domain list empty.
- Integrate with CF7's form-tag generator.

The plugin must use supported CF7 extension APIs. It must not modify CF7 core files or depend on undocumented internal markup.

### Out of scope for v1.0

- Verifying that an email address belongs to a particular company or person.
- DNS, MX, SMTP, mailbox, or external API verification.
- Automatic subdomain matching.
- Automatic conversion of Unicode domain names to Punycode.
- An admin settings page or any visual interface for managing domain rules.
- Per-field custom message attributes in the form-tag syntax.
- JavaScript-based business-domain validation.

A domain that is not blocked is not guaranteed to be a business domain. The plugin provides configurable domain policy, not proof of company ownership.

---

## 2. Form-tag syntax and rendering

The plugin registers a custom CF7 form-tag type named `business_email`.

### Optional field

```text
[business_email your-email]
```

### Required field

```text
[business_email* your-email]
```

### Example with common attributes

All tag options must appear before quoted values:

```text
[business_email* your-email
    id:business-email
    class:form-control
    autocomplete:email
    placeholder "Enter your business email"
]
```

The tag must support these CF7 attributes/options:

- `id`
- `class`
- `placeholder`
- `autocomplete`
- `size`
- `readonly`
- `tabindex`

The following are not supported in v1.0: `disabled`, custom `aria-*` options, `minlength`, and `maxlength`.

The renderer adds these automatically:

- `maxlength="254"`
- `aria-required="true"` on required fields
- `aria-invalid`, and `aria-describedby` pointing to the error message when validation fails

The field must render as an email input and preserve the supplied field name and supported attributes. Attribute values must be escaped using WordPress/CF7 conventions.

### Mail-tags

The submitted value must be available through CF7's normal mail-tag mechanism using the field name, for example:

```text
[your-email]
```

The plugin must not introduce a separate mail-tag syntax.

### Form editor / tag generator

Add a **Business Email** option to CF7's form-tag generator. The generator should allow the form editor to create both optional and required business email fields and configure the supported standard attributes.

Use CF7's supported form-tag generator extension API. Do not inject controls through brittle DOM manipulation.

---

## 3. Domain normalization and matching

Before comparing a submitted email's domain with configured rules:

1. Reject a value longer than 254 characters.
2. Check explicitly for non-ASCII characters in the domain and reject them.
3. Validate the email syntax with `wpcf7_is_email()`, so behaviour matches CF7's email field.
4. Extract the domain portion.
5. Trim surrounding whitespace where appropriate.
6. Convert the domain to lowercase.
7. Validate the domain format.
8. Compare normalized domains using exact matching.

A failure in steps 1, 2, 3, or 7 uses the invalid-email message.

### v1.0 domain policy

- Exact domain matching only.
- `gmail.com` matches `gmail.com`, not `notgmail.com` or `mail.gmail.com`.
- Subdomains are not implicitly included.
- ASCII domains are supported.
- Internationalized domains are accepted only when supplied in ASCII Punycode form (for example, `xn--...`).
- Unicode domains receive the invalid-email message. They are not converted automatically in v1.0.

Invalid email syntax must fail validation before domain rules or developer policy filters are applied.

---

## 4. Domain rules, sources, and precedence

The plugin supports three rule scopes:

1. **Global** — applies to all business email fields unless overridden.
2. **Form-specific** — applies to a particular CF7 form.
3. **Field-specific** — applies to a particular field name within a particular CF7 form.

Each scope supports both blocked and allowed domains.

### Rule sources

| List | Starting value | Modified through |
|---|---|---|
| Global blocked | Predefined plugin list | `befcf7_blocked_domains` |
| Global allowed | Empty | `befcf7_allowed_domains` |
| Form blocked and allowed | Empty | `befcf7_form_blocked_domains`, `befcf7_form_allowed_domains` |
| Field blocked and allowed | Empty | `befcf7_field_blocked_domains`, `befcf7_field_allowed_domains` |

Each filter receives the current list and returns the modified list. Normalize and sanitize the returned list before matching.

All changes to domain rules are made through these filters. The plugin has no settings page and saves no domain lists in the database.

### Rule precedence

Evaluate scopes from most specific to least specific:

1. Field
2. Form
3. Global

At each scope:

1. Check the allowed list first.
2. If the domain is explicitly allowed, return `allowed`.
3. Otherwise, if it is explicitly blocked, return `blocked`.
4. If neither list contains the domain, continue to the next less-specific scope.

Return the first explicit decision. If no scope contains a rule, return `no_rule`.

This means a more-specific rule overrides a less-specific rule. Within the same scope, an explicit allow takes precedence over a block.

Examples:

| Global rule | Form rule | Field rule | Result |
|---|---|---|---|
| Block Gmail | Allow Gmail | No rule | Allowed |
| Block Gmail | Allow Gmail | Block Gmail | Blocked |
| Allow Gmail | Block Gmail | No rule | Blocked |
| Block Gmail | No rule | Allow Gmail | Allowed |
| No rule | No rule | No rule | No rule |

### Suggested resolver result

Keep the resolver's result structured so the validation layer can distinguish the reason for the decision:

```php
[
    'decision' => 'blocked', // allowed | blocked | no_rule
    'scope'    => 'field',   // global | form | field | none
    'domain'   => 'gmail.com',
]
```

The resolver must not flatten all scopes into one list because doing so would lose precedence information.

### Predefined blocked domains

The plugin ships a list of 37,441 free, personal, and temporary email domains in `includes/data/blocked-domains.php`.

| Source | License |
|---|---|
| [free-email-domains](https://github.com/Kikobeats/free-email-domains) | MIT |
| [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains) | CC0 1.0 |
| Project additions, including regional and email alias domains | Part of this plugin |

Requirements:

- Keep the source credits and MIT license notice in the data file, and credit both sources in `readme.txt`.
- Load the file only when a business email value is validated.
- Build the effective list once per scope and request, and look domains up by array key instead of searching the array.
- Do not download or update the list at runtime. Refresh it from the sources before each release.
- Developers modify the list through `befcf7_blocked_domains` and allow domains through `befcf7_allowed_domains`.

The default allowed list is empty. No list of free email domains is complete, and a third-party list can contain wrong entries.

---

## 5. Developer hooks: domain rules and validation

All public hooks must be documented with their arguments, return values, and execution timing. Hook names and argument order should be treated as part of the plugin's public API.

### Domain list filters

Global:

- `befcf7_blocked_domains` — receives and returns the global blocked-domain array.
- `befcf7_allowed_domains` — receives and returns the global allowed-domain array.

Form-specific:

- `befcf7_form_blocked_domains` — receives `$domains, $form_id`.
- `befcf7_form_allowed_domains` — receives `$domains, $form_id`.

Field-specific:

- `befcf7_field_blocked_domains` — receives `$domains, $form_id, $field_name`.
- `befcf7_field_allowed_domains` — receives `$domains, $form_id, $field_name`.

Filters must return arrays of domain strings. The plugin must normalize and validate values before using them. Invalid entries must be ignored safely.

### Final validation filter

Provide:

```php
befcf7_validate_business_email
```

Arguments:

```php
$is_valid, $email, $domain, $form_id, $field_name
```

The filter runs only after the field has passed required/optional handling and email syntax validation, and after the domain resolver has produced its decision.

- `$is_valid` is the current policy result.
- `$email` is the syntactically valid submitted email address.
- `$domain` is the normalized domain.
- `$form_id` is the CF7 form ID.
- `$field_name` is the CF7 field name.

The filter may override the domain-policy decision. It must never make malformed email syntax valid or make an empty required field valid.

Example: allow a trusted partner domain through developer policy:

```php
add_filter(
    'befcf7_validate_business_email',
    function ( $is_valid, $email, $domain, $form_id, $field_name ) {
        if ( 'trusted-partner.example' === $domain ) {
            return true;
        }

        return $is_valid;
    },
    10,
    5
);
```

### Example: add a global blocked domain

```php
add_filter( 'befcf7_blocked_domains', function ( $domains ) {
    $domains[] = 'personalmail.example';

    return $domains;
} );
```

### Example: allow one predefined blocked domain

Allow beats block within the same scope, so this permits Gmail unless a form or field rule blocks it.

```php
add_filter( 'befcf7_allowed_domains', function ( $domains ) {
    $domains[] = 'gmail.com';

    return $domains;
} );
```

### Example: remove a domain from the predefined list

```php
add_filter( 'befcf7_blocked_domains', function ( $domains ) {
    return array_diff( $domains, array( 'yandex.com' ) );
} );
```

### Example: allow a domain for one form

```php
add_filter(
    'befcf7_form_allowed_domains',
    function ( $domains, $form_id ) {
        if ( 123 === (int) $form_id ) {
            $domains[] = 'gmail.com';
        }

        return $domains;
    },
    10,
    2
);
```

### Example: block a domain for one field in one form

```php
add_filter(
    'befcf7_field_blocked_domains',
    function ( $domains, $form_id, $field_name ) {
        if ( 123 === (int) $form_id && 'your-email' === $field_name ) {
            $domains[] = 'partner.example';
        }

        return $domains;
    },
    10,
    3
);
```

Do not add separate `befcf7_is_blocked_domain` or `befcf7_is_allowed_domain` filters in v1.0. The domain-list filters and final validation filter provide the required customization points.

### Validation action

Provide one action for observation, integrations, or logging. It must not change the validation result.

```php
do_action( 'befcf7_after_validate_business_email', $domain, $result, $form_id, $field_name );
```

| `$result` | When | `$domain` |
|---|---|---|
| `valid` | The field passes | Set |
| `required` | A required field is empty | Empty string |
| `invalid` | Bad syntax, unsupported domain format, or too long | Empty string |
| `blocked` | A blocked rule rejects the domain | Set |
| `rejected` | The final validation filter rejects a domain that was not blocked | Set |

The action runs once per field validation, after the final result is known. It does not run for an empty optional field. Never pass the submitted email address to it.

---

## 6. Validation flow

All business email validation must be performed server-side through CF7's custom validation filters:

- `wpcf7_validate_business_email`
- `wpcf7_validate_business_email*`

Register the appropriate validation callbacks using CF7's supported validation extension mechanism. Do not add the field's required/email rules to a separate validation schema or perform message resolution during schema construction.

### Validation sequence

1. Read the submitted value for the business email tag.
2. If the field is required and empty, set the result to `required` and invalidate it with the required-field message.
3. If the field is optional and empty, accept it and stop. No action runs.
4. Check length, non-ASCII domain characters, and email syntax (section 3).
5. Extract, normalize, and check the domain format.
6. If step 4 or 5 fails, set the result to `invalid` and invalidate the field with the invalid-email message.
7. Resolve domain rules using field → form → global precedence.
8. If the resolver returns `blocked`, the current policy result is invalid. If it returns `allowed` or `no_rule`, the current policy result is valid.
9. Apply `befcf7_validate_business_email` to allow developers to override the domain-policy result.
10. If the final result is valid, set the result to `valid`.
11. If the final result is invalid and the resolver returned `blocked`, set the result to `blocked` and use the blocked-domain message.
12. If the final result is invalid and the resolver did not return `blocked`, set the result to `rejected` and use the general message.
13. Attach any error to the correct field through CF7's validation result API.
14. Run `befcf7_after_validate_business_email` once with the result.

The final validation filter must not override required-field or malformed-email failures because it is not run for those cases.

### CF7 integration requirements

- Use the custom validation filters for both optional and required tag types.
- Use CF7's validation result object/API to attach the error to the correct field.
- Do not modify CF7 core files.
- Do not rely on browser-side validation for enforcement.
- The rendered `type="email"` input may provide normal browser email-format assistance, but the server remains authoritative.
- Ensure validation works with AJAX submissions and multiple CF7 forms on the same page.

---

## 7. Error messages and message hooks

Do not add custom message attributes to the form-tag syntax. Do not build a separate message settings page.

The four messages are added to CF7's own **Messages** tab through the `wpcf7_messages` filter, with keys `befcf7_required`, `befcf7_invalid_email`, `befcf7_blocked_domain` and `befcf7_validation`, so each form can edit them. Message order:

1. The current form's Messages tab value, read with `wpcf7_get_message()`.
2. The default message below, when that value is empty (forms saved before the plugin was active have none until saved again).
3. The matching message filter, which receives the result of steps 1-2 as `$message`.

Provide sensible default messages:

| Error type | Default message |
|---|---|
| Required field | Please enter your business email address. |
| Invalid email syntax | Please enter a valid email address. |
| Blocked domain | Please use your business email address. Personal email providers are not accepted. |
| General business email rejection | Please enter an accepted business email address. |

### When each message is used

- **Required:** A required business email field is empty.
- **Invalid email:** A non-empty value fails email syntax validation, is longer than 254 characters, or has an unsupported domain format.
- **Blocked domain:** The domain resolver explicitly returns `blocked`, and the final developer validation filter has not overridden that decision.
- **General validation:** The domain was not rejected by a blocked-domain rule, but a developer's `befcf7_validate_business_email` filter rejects it.

### Message filters

Provide one filter per message type:

- `befcf7_required_message`
- `befcf7_invalid_email_message`
- `befcf7_blocked_domain_message`
- `befcf7_validation_message`

Each message filter receives:

```php
$message, $email, $domain, $form_id, $field_name
```

For required-field failures, `$email` and `$domain` should be empty strings. For invalid email syntax, `$domain` should be an empty string. For domain-related failures, pass the normalized domain.

The message manager must:

1. Select the appropriate default message.
2. Apply the corresponding message filter once, when an actual validation error needs to be reported.
3. Return the final message to the CF7 validation result API.

Do not resolve messages while registering hooks or building validation schemas. Do not apply multiple message filters to the same error.

### Example: customize a blocked-domain message for one field

```php
add_filter(
    'befcf7_blocked_domain_message',
    function ( $message, $email, $domain, $form_id, $field_name ) {
        if ( 123 === (int) $form_id && 'your-email' === $field_name ) {
            return 'Please use your official company email address.';
        }

        return $message;
    },
    10,
    5
);
```

Developers can customize messages globally or conditionally target a particular form and field using the supplied context.

---

## 8. Plugin architecture

Keep responsibilities separated so domain policy, CF7 integration, and message handling can be maintained independently.

Suggested structure:

```text
business-email-field-for-contact-form-7/
├── business-email-field-for-contact-form-7.php
├── readme.txt
├── composer.json
├── phpcs.xml.dist
├── includes/
│   ├── class-plugin.php
│   ├── class-form-tag.php
│   ├── class-validation.php
│   ├── class-domain-validator.php
│   ├── class-domain-rule-resolver.php
│   ├── class-message-manager.php
│   └── data/
│       └── blocked-domains.php
├── languages/
└── tests/
    ├── bootstrap.php
    ├── test-form-tag.php
    ├── test-validation.php
    ├── test-domain-validator.php
    ├── test-domain-rules.php
    └── test-message-manager.php
```

### Class responsibilities

- **Plugin bootstrap:** dependency checks, loading classes, registering hooks.
- **Form-tag class:** register the custom tag, render the input, integrate with the CF7 tag generator.
- **Validation class:** connect custom validation filters to the validation flow and attach field errors.
- **Domain validator class:** validate email/domain syntax, normalize domains, and perform exact matching.
- **Domain rule resolver class:** assemble scoped lists, apply precedence, and return the structured decision.
- **Message manager class:** provide defaults and resolve the appropriate message filter only when an error occurs.

Keep the domain validator independent from the CF7 validation adapter. Keep the message manager independent from the domain resolver.

---

## 9. Security, privacy, performance, compatibility, and quality

### Security

**Input**

- Read the submitted value with `WPCF7_Submission::get_instance()->get_posted_data( $field_name )`, so validation checks the same value CF7 mails. Do not read `$_POST` directly.
- Accept strings only. An array or other type fails with the invalid-email message.
- Do not run `sanitize_email()` before validation. It removes characters and can make a bad value look valid.
- Check the length before any other string processing.
- Process submissions only through CF7. Add no custom request handlers, AJAX actions, or REST routes.

**Output**

- Escape at the point of output, using functions such as `esc_attr()`, `esc_html()`, and `wpcf7_format_atts()`.
- Treat error messages as plain text and strip tags from filtered messages.

**Developer filter results**

- Normalize and validate every domain returned by a filter.
- If a domain list filter returns something other than an array, keep the unfiltered list, so a coding mistake does not unblock every domain.
- Cast the `befcf7_validate_business_email` result to a boolean.
- If a message filter returns an empty or non-string value, use the default message.

**General**

- Add an `ABSPATH` guard to every PHP file loaded by WordPress.
- Do not use `eval()`, `extract()`, `unserialize()`, or file writes.
- Show dependency notices only to users who can activate plugins, with escaped output.
- Any admin action added later must check capabilities and a nonce.
- Do not expose internal errors or sensitive data to visitors.

### Privacy

- Do not store or log submitted email addresses by default.
- Do not send email addresses or domains to external services.
- Do not make external HTTP requests for validation.
- Developer actions must not receive the full submitted email address.
- The plugin saves no options or data, so it needs no `uninstall.php`.

### Performance

**Front-end assets**

- v1.0 ships no front-end CSS or JavaScript. The field uses CF7's markup, and validation runs on the server.
- If an asset becomes necessary, register it on `wp_enqueue_scripts` and enqueue it only from the `business_email` form-tag render callback. It then loads only on pages that render the field.
- Do not detect the field by scanning post content. Forms can also come from widgets, templates, or page builders.
- Do not change how CF7 loads its own assets.

**Admin assets**

- Load any tag-generator asset only on CF7 form editor screens.

**PHP and database**

- On ordinary requests, only register hooks and the form-tag. Do no other work.
- Load the validation, rule resolver, and message classes only when they are needed.
- Include `blocked-domains.php` only during business email validation, never on page views.
- Add no database queries, options, transients, custom tables, or scheduled events.
- Make no external HTTP requests.

### Compatibility

- Detect whether Contact Form 7 is active and compatible before registering CF7 integrations.
- Fail gracefully if CF7 is inactive; do not cause a fatal error.
- Define and test the minimum supported WordPress, PHP, and CF7 versions before release.
- Use supported CF7 extension APIs and avoid undocumented internals.
- Be compatible with standard CF7 AJAX form submissions and pages containing multiple forms.

### Coding standards and PHPCS

- Follow WordPress Coding Standards using PHPCS 3.x and WPCS 3.x.
- Keep `phpcs.xml.dist` in the repository root. It applies the `WordPress` and `PHPCompatibilityWP` rulesets and sets the text domain and prefixes.
- Run `composer lint` to check and `composer lint:fix` to apply automatic fixes.
- Release with zero errors and zero warnings.
- Do not disable whole files or rule groups. Each `phpcs:ignore` names the exact sniff and states the reason.
- Use the `befcf7_`, `BEFCF7_`, or `BusinessEmailFieldForCF7` prefix for global names.
- Add DocBlocks to files, classes, methods, and hooks, and translator comments for strings with placeholders.
- PHPCompatibility does not detect every newer PHP feature, so also run `php -l` and the tests on each supported PHP version.
- Run the PHPCS check and tests automatically on every pull request.
- Keep development files, such as `tests/`, `vendor/`, and `phpcs.xml.dist`, out of the release package.

### Code quality

- Make all user-facing strings translation-ready.
- Include a valid plugin header and WordPress.org-compatible `readme.txt`.
- Use the text domain `business-email-field-for-contact-form-7`.
- Run Plugin Check and relevant automated tests before release.

---

## 10. Development milestones

### Milestone 1 — Plugin foundation

- Create plugin structure and bootstrap.
- Add plugin header, constants, text domain, and dependency checks.
- Confirm behavior when CF7 is inactive.
- Set up Composer, `phpcs.xml.dist`, and automatic checks.
- Add independent domain validator and rule resolver classes.

### Milestone 2 — CF7 form-tag and tag generator

- Register `business_email` and `business_email*`.
- Render the email input with supported CF7 attributes.
- Integrate the Business Email field into CF7's form-tag generator.
- Confirm mail-tag compatibility.

### Milestone 3 — Domain rules and server-side validation

- Add the predefined blocked-domain list; keep the allowed list empty.
- Implement global, form, and field domain-list filters.
- Implement field → form → global rule precedence.
- Implement exact domain matching and Punycode-only internationalized domain support.
- Implement `wpcf7_validate_business_email` and `wpcf7_validate_business_email*`.
- Implement the final `befcf7_validate_business_email` filter.
- Implement the `befcf7_after_validate_business_email` action.

### Milestone 4 — Error messages

- Implement the independent message manager.
- Add default required, invalid-email, blocked-domain, and general validation messages.
- Add the four message filters.
- Ensure each message filter is applied once and only when its error is reported.

### Milestone 5 — Testing and release preparation

- Add automated tests for form tags, rendering, validation, rule precedence, messages, and the validation action.
- Test AJAX submissions and multiple forms.
- Test with CF7 inactive and active.
- Run WordPress Coding Standards and Plugin Check.
- Complete `readme.txt`, translation readiness, and release documentation, including all hooks.

---

## 11. Testing requirements

### Form-tag tests

- Optional and required tag parsing.
- Correct input type and field name.
- `id`, `class`, `placeholder`, `autocomplete`, `size`, `readonly`, and `tabindex`.
- Automatic `maxlength="254"` and `aria-*` attributes.
- Unsupported attributes are not rendered.
- Correct escaping of attribute values.
- Tag generator output for optional and required fields.
- CF7 mail-tag compatibility.

### Validation tests

- Required empty field is rejected.
- Optional empty field is accepted.
- Valid email syntax proceeds to domain policy.
- Invalid email syntax is rejected before domain filters run.
- Blocked domain is rejected.
- Unlisted domain is accepted by default.
- Allowed domain is accepted.
- Final developer validation filter can override domain policy but cannot override required or syntax failures.
- Correct field receives the validation error.
- Values longer than 254 characters are rejected.
- The action runs once with the correct result, domain, form ID, and field name.
- The action does not run for an empty optional field and never receives the email address.

### Domain normalization and resolver tests

- Uppercase and lowercase domains normalize consistently.
- Exact matching prevents partial-domain matches.
- Subdomains do not match parent-domain rules.
- Punycode domains are accepted as ASCII.
- Unicode domains receive the invalid-email message.
- Invalid configured entries are ignored.
- Field rules override form and global rules.
- Form rules override global rules.
- Allow beats block within the same scope.
- Global, form, and field filters receive the correct arguments.
- Multiple forms and fields resolve independently.

### Message tests

- Correct message appears for each error type.
- General message is used when the final developer validation filter rejects a domain that was not blocked by the resolver.
- Message filters receive the documented context.
- Required and invalid-syntax errors pass an empty domain.
- Each message filter runs once per reported error.
- A message filter can target a particular form and field.

### Default list and lifecycle tests

- The predefined domains are blocked on a fresh activation.
- Common providers (for example, `gmail.com`, `yahoo.co.in`, and `mailinator.com`) remain in the list after each refresh.
- Known business domains are not in the list.
- The data file is not loaded on requests without business email validation.
- The default allowed list is empty.
- Filters can add and remove predefined domains.
- An allowed domain overrides a block at the same scope.
- The plugin saves no options.
- CF7 inactive state does not cause fatal errors.

### Performance tests

- A page without the field loads no plugin assets.
- A page with the field loads only assets that the field needs (none in v1.0).
- Page views do not include `blocked-domains.php`, including pages that show the field.
- The plugin adds no database queries or external requests on the front end.
- Measure validation time and peak memory with the full domain list, with and without opcache.

### Security tests

- Array and over-long submitted values are rejected without PHP errors.
- HTML in a filtered message is not rendered.
- Quotes and markup in tag attributes are escaped.
- Invalid return values from filters follow the documented fallbacks.

### Integration and quality tests

- CF7 AJAX submissions.
- Multiple CF7 forms on one page.
- Required and optional fields in the same form.
- No external HTTP requests.
- No submitted email logging or storage.
- No CF7 core modifications.
- WordPress Coding Standards and Plugin Check.

---

## 12. v1.0 acceptance criteria

The release is ready when all of the following are true:

- [ ] The plugin activates safely with Contact Form 7 active or inactive.
- [ ] CF7 recognizes `[business_email your-email]` and `[business_email* your-email]`.
- [ ] The field appears in the CF7 form-tag generator.
- [ ] The rendered field is an escaped `<input type="email">` with supported attributes.
- [ ] The submitted value works with normal CF7 mail-tags.
- [ ] Required and email syntax validation run server-side through the two custom CF7 validation filters.
- [ ] The plugin blocks the predefined domains and accepts unlisted domains by default.
- [ ] The default allowed list is empty.
- [ ] Global, form-specific, and field-specific rules work through documented hooks.
- [ ] Rule resolution follows field → form → global precedence, with allow taking precedence over block at the same scope.
- [ ] Domain matching is exact and international domains are supported only in Punycode form.
- [ ] The final validation filter can override domain-policy decisions without overriding required or malformed-email failures.
- [ ] All four default error messages and their corresponding message filters work as documented.
- [ ] Message filters run only when an error is actually reported, and each relevant filter runs once.
- [ ] No custom message attributes or separate message settings page are included in v1.0; the four messages are editable in each form's CF7 Messages tab.
- [ ] No external validation services or requests are used.
- [ ] No plugin assets load on pages that do not render the field.
- [ ] The domain data file loads only during business email validation.
- [ ] No submitted email addresses are logged or stored by the plugin.
- [ ] The validation action runs as documented.
- [ ] The plugin has no settings page and saves no data.
- [ ] `composer lint` reports no errors or warnings.
- [ ] Security tests pass.
- [ ] Automated tests and Plugin Check pass.

---

## 13. Public API stability

The following are public extension points and must be documented and maintained consistently within the v1.x release series:

- `befcf7_blocked_domains`
- `befcf7_allowed_domains`
- `befcf7_form_blocked_domains`
- `befcf7_form_allowed_domains`
- `befcf7_field_blocked_domains`
- `befcf7_field_allowed_domains`
- `befcf7_validate_business_email`
- `befcf7_required_message`
- `befcf7_invalid_email_message`
- `befcf7_blocked_domain_message`
- `befcf7_validation_message`
- `befcf7_after_validate_business_email`

---

## Implementation notes

- Verify the exact CF7 APIs and supported minimum version during implementation rather than relying on undocumented internals.
- Keep the domain validator, rule resolver, CF7 validation adapter, and message manager independently testable.
- If a planned CF7 integration point is not available as a supported public API in the chosen minimum version, document the compatibility limitation and choose a supported alternative rather than manipulating CF7's internal admin markup.
- Keep v1.0 focused on reliable server-side validation, clear domain-rule precedence, simple form-tag syntax, and developer-friendly hooks.
