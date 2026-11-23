@php
    $formValue = static fn (string $field, mixed $default = '') => $formActive ? old($field, $default) : $default;
    $avatarPreviewUrl = $isEditing && $empleado?->avatar ? asset('storage/'.$empleado->avatar) : '';
@endphp

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-email" class="form-label">Correo electrónico</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-envelope" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-email"
                type="email"
                name="email"
                class="form-control @if ($formActive && $errors->has('email')) is-invalid @endif"
                value="{{ $formValue('email', $empleado?->usuario?->email ?? '') }}"
                maxlength="255"
                required>
        </div>
        @if ($formActive)
            @error('email')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-sucursal" class="form-label">Sucursal</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-shop" aria-hidden="true"></i></span>
            <select
                id="{{ $formPrefix }}-sucursal"
                name="sucursal_id"
                class="form-select @if ($formActive && $errors->has('sucursal_id')) is-invalid @endif"
                required>
                <option value="" disabled @selected((string) $formValue('sucursal_id', $empleado?->sucursal_id ?? '') === '')>Selecciona una sucursal</option>
                @foreach ($sucursales as $sucursalOption)
                    <option value="{{ $sucursalOption->id }}" @selected((string) $formValue('sucursal_id', $empleado?->sucursal_id ?? '') === (string) $sucursalOption->id)>
                        {{ $sucursalOption->nombre }}
                    </option>
                @endforeach
            </select>
        </div>
        @if ($formActive)
            @error('sucursal_id')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-nombres" class="form-label">Nombres</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-nombres"
                type="text"
                name="nombres"
                class="form-control @if ($formActive && $errors->has('nombres')) is-invalid @endif"
                value="{{ $formValue('nombres', $empleado?->nombres ?? '') }}"
                maxlength="255"
                required>
        </div>
        @if ($formActive)
            @error('nombres')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-apellidos" class="form-label">Apellidos</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-person-vcard" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-apellidos"
                type="text"
                name="apellidos"
                class="form-control @if ($formActive && $errors->has('apellidos')) is-invalid @endif"
                value="{{ $formValue('apellidos', $empleado?->apellidos ?? '') }}"
                maxlength="255"
                required>
        </div>
        @if ($formActive)
            @error('apellidos')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-tipo-doc" class="form-label">Tipo de documento</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-card-text" aria-hidden="true"></i></span>
            <select
                id="{{ $formPrefix }}-tipo-doc"
                name="tipo_doc"
                class="form-select @if ($formActive && $errors->has('tipo_doc')) is-invalid @endif"
                required>
                @foreach (['CI' => 'CI', 'DNI' => 'DNI', 'RUC' => 'RUC', 'PASAPORTE' => 'Pasaporte', 'OTRO' => 'Otro'] as $value => $label)
                    <option value="{{ $value }}" @selected($formValue('tipo_doc', $empleado?->tipo_doc ?? 'CI') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        @if ($formActive)
            @error('tipo_doc')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-numero-doc" class="form-label">Número de documento</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-123" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-numero-doc"
                type="text"
                name="numero_doc"
                class="form-control @if ($formActive && $errors->has('numero_doc')) is-invalid @endif"
                value="{{ $formValue('numero_doc', $empleado?->numero_doc ?? '') }}"
                maxlength="50"
                required>
        </div>
        @if ($formActive)
            @error('numero_doc')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
        @unless ($isEditing)
            <div class="form-text">La contraseña inicial del usuario será este número de documento.</div>
        @endunless
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-telefono" class="form-label">Teléfono</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-telephone" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-telefono"
                type="tel"
                name="telefono"
                class="form-control @if ($formActive && $errors->has('telefono')) is-invalid @endif"
                value="{{ $formValue('telefono', $empleado?->telefono ?? '') }}"
                maxlength="50"
                required>
        </div>
        @if ($formActive)
            @error('telefono')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-profesion" class="form-label">Profesión</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-briefcase" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-profesion"
                type="text"
                name="profesion"
                class="form-control @if ($formActive && $errors->has('profesion')) is-invalid @endif"
                value="{{ $formValue('profesion', $empleado?->profesion ?? '') }}"
                maxlength="150"
                required>
        </div>
        @if ($formActive)
            @error('profesion')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>

<div class="mb-3">
    <label for="{{ $formPrefix }}-direccion" class="form-label">Dirección</label>
    <div class="input-group">
        <span class="input-group-text align-items-start pt-2"><i class="bi bi-geo-alt" aria-hidden="true"></i></span>
        <textarea
            id="{{ $formPrefix }}-direccion"
            name="direccion"
            class="form-control @if ($formActive && $errors->has('direccion')) is-invalid @endif"
            rows="2"
            required>{{ $formValue('direccion', $empleado?->direccion ?? '') }}</textarea>
    </div>
    @if ($formActive)
        @error('direccion')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    @endif
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-fecha-nacimiento" class="form-label">Fecha de nacimiento</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-calendar-event" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-fecha-nacimiento"
                type="date"
                name="fecha_nacimiento"
                class="form-control @if ($formActive && $errors->has('fecha_nacimiento')) is-invalid @endif"
                value="{{ $formValue('fecha_nacimiento', $empleado?->fecha_nacimiento ?? '') }}"
                required>
        </div>
        @if ($formActive)
            @error('fecha_nacimiento')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-genero" class="form-label">Género</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-gender-ambiguous" aria-hidden="true"></i></span>
            <select
                id="{{ $formPrefix }}-genero"
                name="genero"
                class="form-select @if ($formActive && $errors->has('genero')) is-invalid @endif"
                required>
                <option value="M" @selected($formValue('genero', $empleado?->genero ?? 'M') === 'M')>Masculino</option>
                <option value="F" @selected($formValue('genero', $empleado?->genero ?? 'M') === 'F')>Femenino</option>
            </select>
        </div>
        @if ($formActive)
            @error('genero')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>

<div class="row">
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-estado" class="form-label">Estado</label>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-toggle-on" aria-hidden="true"></i></span>
            <select
                id="{{ $formPrefix }}-estado"
                name="estado"
                class="form-select @if ($formActive && $errors->has('estado')) is-invalid @endif"
                required>
                <option value="activo" @selected($formValue('estado', $empleado?->estado ?? 'activo') === 'activo')>Activo</option>
                <option value="inactivo" @selected($formValue('estado', $empleado?->estado ?? 'activo') === 'inactivo')>Inactivo</option>
            </select>
        </div>
        @if ($formActive)
            @error('estado')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
    <div class="col-md-6 mb-3">
        <label for="{{ $formPrefix }}-avatar" class="form-label">Fotografía (opcional)</label>
        <div class="border rounded p-2 mb-2 text-center">
            <img
                id="{{ $formPrefix }}-avatar-preview"
                src="{{ $avatarPreviewUrl }}"
                alt="Vista previa del avatar"
                class="img-fluid rounded-circle {{ $avatarPreviewUrl !== '' ? '' : 'd-none' }}"
                style="width: 88px; height: 88px; object-fit: cover;">
            <div
                id="{{ $formPrefix }}-avatar-placeholder"
                class="{{ $avatarPreviewUrl !== '' ? 'd-none' : '' }} py-1 text-muted">
                <i class="bi bi-person-circle fs-3" aria-hidden="true"></i>
                <p class="mb-0 mt-1">Vista previa del avatar</p>
            </div>
        </div>
        <div class="input-group">
            <span class="input-group-text"><i class="bi bi-image" aria-hidden="true"></i></span>
            <input
                id="{{ $formPrefix }}-avatar"
                type="file"
                name="avatar"
                class="form-control @if ($formActive && $errors->has('avatar')) is-invalid @endif"
                accept="image/jpeg,image/png,image/webp"
                data-avatar-input
                data-avatar-preview="{{ $formPrefix }}-avatar-preview"
                data-avatar-placeholder="{{ $formPrefix }}-avatar-placeholder"
                data-avatar-initial-src="{{ $avatarPreviewUrl }}">
        </div>
        <div class="form-text">JPG, PNG o WebP; máximo 2 MB.</div>
        @if ($formActive)
            @error('avatar')
                <div class="invalid-feedback d-block">{{ $message }}</div>
            @enderror
        @endif
    </div>
</div>
