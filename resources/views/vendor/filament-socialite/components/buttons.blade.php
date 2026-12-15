{{--
    Intentionally empty. The Elektramat SSO button is rendered before the login
    form via the `panels::auth.login.form.before` render hook (see
    AdminPanelProvider), so SSO is the primary action and the email/password
    form is a secondary fallback below it.
--}}
