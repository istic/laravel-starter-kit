@php
    $passkeys = auth()->user()->passkeys()->latest()->get();
    $canManage = time() - (int) session('auth.password_confirmed_at', 0) < (int) config('auth.password_timeout', 10800);
@endphp

<section id="passkeys" class="card shadow-sm mb-4">
    <div class="card-body">
        <h2 class="h5">Passkeys</h2>
        <p class="text-body-secondary">
            Sign in with your fingerprint, face or device PIN instead of a password. Your password keeps working too.
        </p>

        @if (session('status') === 'passkey-registered')
            <div class="alert alert-success">Passkey added.</div>
        @elseif (session('status') === 'passkey-deleted')
            <div class="alert alert-success">Passkey removed.</div>
        @endif

        @if ($passkeys->isEmpty())
            <p class="mb-3">You haven't added any passkeys yet.</p>
        @else
            <div class="table-responsive mb-3">
                <table class="table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col">Name</th>
                            <th scope="col">Added</th>
                            <th scope="col">Last used</th>
                            @if ($canManage)
                                <th scope="col"><span class="visually-hidden">Actions</span></th>
                            @endif
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($passkeys as $passkey)
                            <tr>
                                <td>{{ $passkey->name }}</td>
                                <td>{{ $passkey->created_at?->diffForHumans() }}</td>
                                <td>{{ $passkey->last_used_at?->diffForHumans() ?? 'Never' }}</td>
                                @if ($canManage)
                                    <td class="text-end">
                                        <form method="POST" action="{{ route('passkey.destroy', $passkey) }}">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="btn btn-sm btn-outline-danger">Remove</button>
                                        </form>
                                    </td>
                                @endif
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif

        @if ($canManage)
            <form data-passkey-register class="row g-2 align-items-end">
                <div class="col-sm">
                    <label for="passkey_name" class="form-label">Name for a new passkey</label>
                    <input id="passkey_name" type="text" name="name" required maxlength="255" placeholder="e.g. Work laptop"
                        class="form-control">
                </div>
                <div class="col-sm-auto">
                    <button type="submit" class="btn btn-primary">Add a passkey</button>
                </div>
                <div class="col-12">
                    <div data-passkey-error class="text-danger small" role="alert" hidden></div>
                </div>
            </form>
            <p data-passkey-unsupported class="text-body-secondary small mb-0" hidden>
                This browser doesn't support passkeys.
            </p>
        @else
            <a href="{{ route('profile.passkeys') }}" class="btn btn-outline-primary">Confirm your password to manage passkeys</a>
        @endif
    </div>
</section>
