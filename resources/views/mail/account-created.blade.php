<div style="font-family:Arial,sans-serif;max-width:520px;color:#222">
  <h2>Welcome to {{ config('app.name') }}</h2>
  <p>Hi {{ $user->name }}, your {{ $user->role }} account has been created.</p>
  <table cellpadding="6" style="background:#f4f4f5;border-radius:6px">
    <tr><td>Login (email)</td><td><b>{{ $user->email }}</b></td></tr>
    <tr><td>Temporary password</td><td><b style="font-family:monospace">{{ $password }}</b></td></tr>
  </table>
  <p><a href="{{ $loginUrl }}">Log in</a></p>
  <p>To set your own password, use <a href="{{ $resetUrl }}">Forgot password</a> on the login page.</p>
</div>
