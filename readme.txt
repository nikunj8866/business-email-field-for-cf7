=== Business Email Field for Contact Form 7 ===
Contributors: nikunj8866
Tags: contact form 7, email validation, business email, lead generation, disposable email
Requires at least: 6.6
Tested up to: 7.1
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Adds a Business Email field to Contact Form 7 that rejects free, personal and temporary email addresses.

== Description ==

Business Email Field for Contact Form 7 adds a new **Business Email** field type to Contact Form 7. It works like the standard email field, but rejects addresses from free, personal and temporary (disposable) email providers such as Gmail, Yahoo, Outlook and Mailinator.

Use it on B2B lead forms, demo requests, quote requests and trial sign-ups where you want a work address.

= Features =

* A `[business_email]` form-tag, available in the Contact Form 7 form-tag generator.
* Required (`[business_email*]`) and optional fields.
* Over 37,000 free, personal and temporary email domains blocked out of the box.
* Server-side validation through Contact Form 7. Works with AJAX submissions and several forms on one page.
* Developer hooks to allow or block domains for the whole site, one form or one field, and to override messages in code.
* Error messages you can edit per form in the Contact Form 7 **Messages** tab.
* No settings page of its own, no extra database tables or options, no front-end CSS or JavaScript and no external requests.

= What it does not do =

The plugin checks the domain of an email address against a list. It does not check that the address exists, that the mailbox can receive mail, or that the person works for the company. A domain that is not on the list is not guaranteed to be a business domain.

Domain matching is exact: a rule for `example.com` does not cover `mail.example.com`. Internationalized domain names are accepted only in Punycode form (`xn--...`).

= Privacy =

The plugin does not store, log or send submitted email addresses anywhere. It makes no external HTTP requests.

= Credits =

The predefined blocked-domain list combines:

* [free-email-domains](https://github.com/Kikobeats/free-email-domains) by Microlink, MIT License.
* [disposable-email-domains](https://github.com/disposable-email-domains/disposable-email-domains), CC0 1.0.
* Additional email alias and regional provider domains maintained by this plugin.

The full MIT License notice is included in `includes/data/blocked-domains.php`.

== Installation ==

1. Install and activate [Contact Form 7](https://wordpress.org/plugins/contact-form-7/) 6.0 or later.
2. Install and activate this plugin from **Plugins > Add New**, or upload the `business-email-field-for-contact-form-7` folder to `/wp-content/plugins/`.
3. Edit a contact form and click **business email** in the form-tag generator, or type the tag yourself:

`[business_email* your-email placeholder "Your work email"]`

4. Use the field's mail-tag, for example `[your-email]`, in the Mail tab as usual.

== Frequently Asked Questions ==

= Which form-tag options are supported? =

`id`, `class`, `placeholder`, `autocomplete`, `size`, `readonly`, `tabindex` and a default value. The input always gets `maxlength="254"`. Put options before quoted values:

`[business_email* your-email id:work-email class:form-control autocomplete:email placeholder "Work email"]`

= How do I allow Gmail (or another blocked domain)? =

Add this to your theme's `functions.php` or a small custom plugin:

`
add_filter( 'befcf7_allowed_domains', function ( $domains ) {
	$domains[] = 'gmail.com';
	return $domains;
} );
`

= How do I block another domain? =

`
add_filter( 'befcf7_blocked_domains', function ( $domains ) {
	$domains[] = 'personalmail.example';
	return $domains;
} );
`

= How do I change the error message? =

Edit the form, open the **Messages** tab and change the four "Business email" messages. Each form has its own messages.

Forms created before you activated this plugin show the default messages there; save the form once to store them.

To change a message in code instead (for example for every form at once), use a filter:

`
add_filter( 'befcf7_blocked_domain_message', function ( $message ) {
	return 'Please use your company email address.';
} );
`

= Can I use different rules on different forms? =

Yes. Use the form and field filters described under **Developer hooks**. A field rule beats a form rule, and a form rule beats a global rule.

= Is there a settings page? =

No. Error messages are edited in each form's Messages tab. Domain rules are changed with filters, so they can live in version control.

= Does it work without Contact Form 7? =

No. WordPress asks you to install Contact Form 7 first. If Contact Form 7 is missing or older than 6.0, the plugin does nothing and shows a notice to administrators.

== Screenshots ==

1. A Gmail address is rejected with a clear message when the form is submitted.
2. A company email address is accepted and the message is sent.
3. The Business Email panel in the Contact Form 7 form-tag generator.
4. The `[business_email*]` form-tag in the Contact Form 7 form editor.
5. The business email error messages in the form's Messages tab.

== Developer hooks ==

= Domain lists =

Each list filter receives an array of domains and must return an array. Returned domains are lowercased and checked; invalid entries are ignored. If a filter returns something that is not an array, the unfiltered list is used. Lists are built once per request, during validation only.

* `befcf7_blocked_domains( array $domains )` - global blocked domains. Starts with the predefined list.
* `befcf7_allowed_domains( array $domains )` - global allowed domains. Starts empty.
* `befcf7_form_blocked_domains( array $domains, int $form_id )` - blocked domains for one form. Starts empty.
* `befcf7_form_allowed_domains( array $domains, int $form_id )` - allowed domains for one form. Starts empty.
* `befcf7_field_blocked_domains( array $domains, int $form_id, string $field_name )` - blocked domains for one field. Starts empty.
* `befcf7_field_allowed_domains( array $domains, int $form_id, string $field_name )` - allowed domains for one field. Starts empty.

Rules are checked field first, then form, then global. In each scope, an allowed domain wins over a blocked domain. The first match decides. Examples:

* Global blocks Gmail, form allows Gmail: allowed.
* Global blocks Gmail, form allows Gmail, field blocks Gmail: blocked.
* Global allows Gmail, form blocks Gmail: blocked.

Allow Gmail on form 123 only:

`
add_filter( 'befcf7_form_allowed_domains', function ( $domains, $form_id ) {
	if ( 123 === (int) $form_id ) {
		$domains[] = 'gmail.com';
	}
	return $domains;
}, 10, 2 );
`

Remove a domain from the predefined list:

`
add_filter( 'befcf7_blocked_domains', function ( $domains ) {
	return array_diff( $domains, array( 'yandex.com' ) );
} );
`

= Final validation =

`befcf7_validate_business_email( bool $is_valid, string $email, string $domain, int $form_id, string $field_name )`

Runs after the domain rules, only for non-empty, well-formed addresses. Return `true` to accept or `false` to reject. It cannot make an empty required field or a malformed address valid. The result is cast to a boolean.

`
add_filter( 'befcf7_validate_business_email', function ( $is_valid, $email, $domain ) {
	if ( 'trusted-partner.example' === $domain ) {
		return true;
	}
	return $is_valid;
}, 10, 3 );
`

= Messages =

Messages come from the form's **Messages** tab (or the default below if that field is empty), then pass through the matching filter, so code can still override them for a form or field.

Each message filter receives `( string $message, string $email, string $domain, int $form_id, string $field_name )` and runs once, only when that error is shown. `$message` is the Messages tab value. HTML tags are stripped. An empty or non-string return value falls back to the Messages tab value.

* `befcf7_required_message` - required field is empty. `$email` and `$domain` are empty. Default: "Please enter your business email address."
* `befcf7_invalid_email_message` - not a valid email address, too long, or an unsupported domain format. `$domain` is empty. Default: "Please enter a valid email address."
* `befcf7_blocked_domain_message` - a domain rule blocked the domain. Default: "Please use your business email address. Personal email providers are not accepted."
* `befcf7_validation_message` - `befcf7_validate_business_email` rejected a domain that no rule blocked. Default: "Please enter an accepted business email address."

= Action =

`befcf7_after_validate_business_email( string $domain, string $result, int $form_id, string $field_name )`

Fires once after each business email field is validated, for logging or integrations. It does not fire for an empty optional field and never receives the email address. `$result` is one of `valid`, `required`, `invalid`, `blocked` or `rejected`. `$domain` is empty for `required` and `invalid`.

== Changelog ==

= 1.0.0 =
* First release.

== Upgrade Notice ==

= 1.0.0 =
First release.
