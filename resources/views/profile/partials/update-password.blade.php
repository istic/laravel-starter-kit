<section class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5">Update password</h2>
        <p class="text-body-secondary">Use a long, random password that you don't use anywhere else.</p>

        @if (session('status') === 'password-updated')
            <div class="alert alert-success">Password updated.</div>
        @endif

        <form method="POST" action="{{ route('user-password.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="current_password" class="form-label">Current password</label>
                <input id="current_password" type="password" name="current_password" required autocomplete="current-password"
                    class="form-control @error('current_password', 'updatePassword') is-invalid @enderror">
                @error('current_password', 'updatePassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="new_password" class="form-label">New password</label>
                <input id="new_password" type="password" name="password" required autocomplete="new-password"
                    class="form-control @error('password', 'updatePassword') is-invalid @enderror">
                @error('password', 'updatePassword')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="new_password_confirmation" class="form-label">Confirm new password</label>
                <input id="new_password_confirmation" type="password" name="password_confirmation" required autocomplete="new-password"
                    class="form-control">
            </div>

            <button type="submit" class="btn btn-primary">Update password</button>
        </form>
    </div>
</section>
