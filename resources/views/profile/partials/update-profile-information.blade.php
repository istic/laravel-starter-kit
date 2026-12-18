<section class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5">Profile information</h2>
        <p class="text-body-secondary">Your name and email address.</p>

        @if (session('status') === 'profile-information-updated')
            <div class="alert alert-success">Profile saved.</div>
        @endif

        <form method="POST" action="{{ route('user-profile-information.update') }}">
            @csrf
            @method('PUT')

            <div class="mb-3">
                <label for="name" class="form-label">Name</label>
                <input id="name" type="text" name="name" value="{{ old('name', auth()->user()->name) }}" required autocomplete="name"
                    class="form-control @error('name', 'updateProfileInformation') is-invalid @enderror">
                @error('name', 'updateProfileInformation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email', auth()->user()->email) }}" required autocomplete="username"
                    class="form-control @error('email', 'updateProfileInformation') is-invalid @enderror">
                @error('email', 'updateProfileInformation')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
                <div class="form-text">Changing your email address means verifying the new one.</div>
            </div>

            <button type="submit" class="btn btn-primary">Save</button>
        </form>
    </div>
</section>
