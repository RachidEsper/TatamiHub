{{-- Formulario compartido por create y edit. Recibe $user, $action y $method. --}}
{{-- Cada campo con error lleva aria-invalid y aria-describedby apuntando al mensaje. --}}
<form method="POST" action="{{ $action }}" class="card" novalidate>
    @csrf
    @if ($method !== 'POST')
        @method($method)
    @endif

    <div class="card-body stack">
        <div class="form-grid">
            <div class="field">
                <label for="name">Nombre</label>
                <input id="name" name="name" class="input" value="{{ old('name', $user->name) }}" required maxlength="255"
                       autocomplete="name" @error('name') aria-invalid="true" aria-describedby="name-error" @enderror>
                @error('name') <span class="field-error" id="name-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="email">Correo</label>
                <input id="email" name="email" type="email" class="input" value="{{ old('email', $user->email) }}" required maxlength="255"
                       autocomplete="email" @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email') <span class="field-error" id="email-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="role">Rol</label>
                <select id="role" name="role" class="select" required
                        @error('role') aria-invalid="true" aria-describedby="role-error" @enderror>
                    @foreach (\App\Models\User::ROLES as $value => $label)
                        <option value="{{ $value }}" @selected(old('role', $user->role) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                @error('role') <span class="field-error" id="role-error">{{ $message }}</span> @enderror
            </div>
        </div>

        <div class="form-grid">
            <div class="field">
                <label for="password">Contraseña</label>
                <input id="password" name="password" type="password" class="input" autocomplete="new-password"
                       minlength="8" @required(! $user->exists)
                       aria-describedby="password-hint @error('password') password-error @enderror"
                       @error('password') aria-invalid="true" @enderror>
                <span class="field-hint" id="password-hint">
                    @if ($user->exists)
                        Dejala vacía para conservar la contraseña actual. Si la cambiás: mínimo 8 caracteres, con letras y números.
                    @else
                        Mínimo 8 caracteres, con letras y números.
                    @endif
                </span>
                @error('password') <span class="field-error" id="password-error">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Repetir contraseña</label>
                <input id="password_confirmation" name="password_confirmation" type="password" class="input"
                       autocomplete="new-password" @required(! $user->exists)>
            </div>
        </div>

        <div class="form-actions">
            <a href="{{ $user->exists ? route('users.show', $user) : route('users.index') }}" class="btn btn-outline">Volver</a>
            <button type="submit" class="btn btn-primary">{{ $user->exists ? 'Guardar cambios' : 'Crear usuario' }}</button>
        </div>
    </div>
</form>
