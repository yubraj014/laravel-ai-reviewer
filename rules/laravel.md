Review the changed code against this Laravel checklist. Only report a rule when the diff actually violates it.

SECURITY
- SQL injection: raw SQL, DB::select/statement, whereRaw, orderByRaw, selectRaw or DB::raw containing string concatenation or interpolated user input. Parameter bindings and the query builder are safe.
- Mass assignment: `$guarded = []`, or create()/update()/fill() called with $request->all(). Sensitive columns (role, is_admin, balance) must not be mass assignable.
- Authorization: state-changing or data-returning routes/controller methods with no policy, gate, authorize() call, or role middleware (broken access control, IDOR). Authentication alone is not authorization.
- Validation: request data used without $request->validate() or a FormRequest.
- XSS: Blade `{!! !!}` on user-controlled data. `{{ }}` is safe.
- File uploads: client-supplied file names, no mime/extension/size validation, files saved inside the public web root.
- Authentication: weak hashing (md5, sha1, crypt) instead of Hash::make; missing session()->regenerate() after login; login routes without throttle middleware; error messages that reveal whether an account exists.
- Secrets: hardcoded keys, tokens or passwords in source; secret comparison with == instead of hash_equals; webhooks without signature verification.
- CSRF: broad CSRF exemptions.
- Deserialization: unserialize() on user-controlled data.
- Open redirects: redirect() to a user-supplied URL.
- Logging: passwords, tokens or full request bodies written to logs.
- Config: APP_DEBUG=true together with APP_ENV=production; insecure cookie settings.

QUALITY AND PERFORMANCE
- N+1 queries: relationships accessed in loops or views without eager loading (with()).
- Unbounded queries: all() or get() on potentially large tables without pagination.
- Business logic that contradicts the documentation or comments next to it.

DO NOT FLAG
- Input that is validated and only validated fields are used.
- Routes or methods protected by a policy, gate or role middleware.
- Escaped Blade output ({{ }}).
- Parameter-bound queries and Eloquent query builder calls.
- Style or naming preferences.
