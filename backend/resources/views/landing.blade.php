@php
    // Contenido fijo de la landing, tomado del frontend de demostración (src/pages/public.js).
    // "image" es la foto de la tarjeta, dentro de public/img.
    $disciplines = [
        ['name' => 'Brazilian Jiu-Jitsu', 'slug' => 'bjj', 'image' => 'bjj.jpg', 'description' => 'Técnica, estrategia y control en cada movimiento.'],
        ['name' => 'Boxeo', 'slug' => 'boxeo', 'image' => 'boxeo.jpg', 'description' => 'Velocidad, coordinación y carácter dentro del ring.'],
        ['name' => 'Muay Thai', 'slug' => 'muaythai', 'image' => 'muaythai.jpg', 'description' => 'Una disciplina completa de golpes, defensa y resistencia.'],
        ['name' => 'MMA', 'slug' => 'mma', 'image' => 'mma.webp', 'description' => 'Entrenamiento integral de combate y acondicionamiento.'],
    ];
    $instructors = [
        ['name' => 'Martín Ríos', 'initials' => 'MR', 'specialty' => 'BJJ y MMA', 'bio' => 'Cinturón negro con diez años formando atletas de todos los niveles.'],
        ['name' => 'Paula Méndez', 'initials' => 'PM', 'specialty' => 'Boxeo', 'bio' => 'Entrenadora enfocada en técnica, confianza y progreso sostenido.'],
        ['name' => 'Diego Salas', 'initials' => 'DS', 'specialty' => 'Muay Thai y MMA', 'bio' => 'Combina fundamentos clásicos con sesiones dinámicas y accesibles.'],
    ];
@endphp
<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#111318">
    <meta name="description" content="TatamiHub: horarios y reservas de clases de Academia Norte.">
    <title>TatamiHub · Academia Norte</title>
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/tatamihub.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
</head>
<body>
    <a class="skip-link" href="#main">Saltar al contenido</a>
    <header class="site-header">
        <div class="container">
            <a class="brand" href="{{ route('home') }}">
                <img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub
            </a>
            <nav class="site-nav" aria-label="Secciones">
                <a href="#disciplinas">Disciplinas</a>
                <a href="#horarios">Horarios</a>
                <a href="#instructores">Instructores</a>
                <a href="#contacto">Contacto</a>
            </nav>
            @auth
                <a class="btn btn-primary" href="{{ route('classes.index') }}">Ir a mis clases</a>
            @else
                <a class="btn btn-primary" href="{{ route('login') }}">Ingresar</a>
            @endauth
        </div>
    </header>

    <main id="main" tabindex="-1">
        <section class="hero">
            <div class="container hero-inner">
                <div>
                    <span class="eyebrow">Academia Norte · Impulsada por TatamiHub</span>
                    <h1>Tu próximo nivel <em>empieza acá.</em></h1>
                    <p>Entrená con instructores que te impulsan. Consultá los horarios y reservá tu lugar en segundos.</p>
                    <div class="hero-actions">
                        <a class="btn btn-primary" href="#horarios">Ver horarios →</a>
                        @auth
                            <a class="btn btn-outline" href="{{ route('classes.index') }}">Reservar una clase</a>
                        @else
                            <a class="btn btn-outline" href="{{ route('login') }}">Ingresar para reservar</a>
                        @endauth
                    </div>
                </div>
                <div class="hero-art">
                    <img src="{{ asset('img/hero.svg') }}" alt="Ilustración de dos atletas entrenando artes marciales">
                    <div class="hero-float">
                        <span class="badge green" aria-hidden="true">●</span>
                        <span><strong>Reservas simples</strong>Elegí tu clase y entrená</span>
                    </div>
                </div>
            </div>
        </section>

        <div class="landing-strip">
            <div class="container"><span>Disciplina</span><span>Comunidad</span><span>Progreso</span><span>Constancia</span></div>
        </div>

        <section class="section" id="disciplinas">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Encontrá tu camino</span>
                        <h2>Disciplinas para moverte</h2>
                        <p>Probá algo nuevo o profundizá lo que te apasiona.</p>
                    </div>
                </div>
                <div class="grid grid-4">
                    @foreach ($disciplines as $discipline)
                        <article class="card discipline-card">
                            <div class="discipline-visual {{ $discipline['slug'] }}">
                                {{-- Decorativa: el nombre de la disciplina ya está en el título de la tarjeta. --}}
                                <img src="{{ asset('img/'.$discipline['image']) }}" alt="" loading="lazy">
                            </div>
                            <div class="card-body">
                                <h3>{{ $discipline['name'] }}</h3>
                                <p>{{ $discipline['description'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section section-white" id="horarios">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Planificá tu semana</span>
                        <h2>Próximas clases</h2>
                        <p>Los cupos se actualizan con cada reserva.</p>
                    </div>
                    <a class="btn btn-outline" href="{{ route('classes.index') }}">Ver todos los horarios</a>
                </div>

                @if ($nextClasses->isEmpty())
                    <div class="empty"><p>No hay clases programadas por el momento.</p></div>
                @else
                    <div class="card">
                        @foreach ($nextClasses as $class)
                            @php($available = $class->availableSpots())
                            <div class="schedule-row">
                                <div><strong>{{ $class->discipline }}</strong><small>{{ $class->instructor }}</small></div>
                                <div>
                                    <strong>{{ ucfirst($class->starts_at->translatedFormat('l d/m')) }}</strong>
                                    <small>{{ $class->starts_at->format('H:i') }} – {{ $class->ends_at->format('H:i') }}</small>
                                </div>
                                <div class="hide-tablet">
                                    <span class="badge {{ $available === 0 ? 'red' : 'green' }}">
                                        {{ $available === 0 ? 'Completa' : $available.' '.($available === 1 ? 'cupo' : 'cupos') }}
                                    </span>
                                </div>
                                <div class="hide-tablet"><small>Capacidad: {{ $class->capacity }}</small></div>
                                <a class="btn btn-outline btn-small" href="{{ route('classes.index') }}">
                                    Reservar<span class="sr-only"> {{ $class->discipline }}, {{ $class->starts_at->translatedFormat('l d/m') }} a las {{ $class->starts_at->format('H:i') }}</span>
                                </a>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        </section>

        <section class="section" id="instructores">
            <div class="container">
                <div class="section-head">
                    <div>
                        <span class="eyebrow">Quienes te acompañan</span>
                        <h2>Entrená con experiencia</h2>
                        <p>Personas que hacen del aprendizaje una experiencia cercana.</p>
                    </div>
                </div>
                <div class="grid grid-3">
                    @foreach ($instructors as $instructor)
                        <article class="card instructor-card">
                            <div class="card-body">
                                <span class="avatar large red" aria-hidden="true">{{ $instructor['initials'] }}</span>
                                <span class="eyebrow">{{ $instructor['specialty'] }}</span>
                                <h3>{{ $instructor['name'] }}</h3>
                                <p>{{ $instructor['bio'] }}</p>
                            </div>
                        </article>
                    @endforeach
                </div>
            </div>
        </section>

        <section class="section contact-section" id="contacto">
            <div class="container contact-wrap">
                <div>
                    <span class="eyebrow">Hablemos</span>
                    <h2>Tu camino empieza con una conversación.</h2>
                    <p>Conocé Academia Norte y elegí la clase que mejor va con vos.</p>
                    <div class="contact-facts">
                        <div><strong>Visitanos</strong><span>Pasaje del Tatami 123, Buenos Aires</span></div>
                        <div><strong>Escribinos</strong><span>hola@academianorte.example</span></div>
                        <div><strong>Llamanos</strong><span>+54 11 5555-0142</span></div>
                    </div>
                </div>

                <form method="POST" action="{{ route('contact.store') }}" class="card card-body stack" novalidate>
                    @csrf
                    <h3>Dejanos tu mensaje</h3>

                    @if (session('contact_status'))
                        <div class="alert alert-success" role="status">{{ session('contact_status') }}</div>
                    @endif

                    <div class="form-grid">
                        <div class="field">
                            <label for="contact-name">Nombre</label>
                            <input id="contact-name" name="name" class="input" value="{{ old('name') }}"
                                   placeholder="Tu nombre" maxlength="120" autocomplete="name" required
                               @error('name', 'contact') aria-invalid="true" aria-describedby="contact-name-error" @enderror>
                            @error('name', 'contact') <span class="field-error" id="contact-name-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="contact-email">Correo</label>
                            <input id="contact-email" name="email" type="email" class="input" value="{{ old('email') }}"
                                   placeholder="nombre@correo.com" maxlength="255" autocomplete="email" required
                                   @error('email', 'contact') aria-invalid="true" aria-describedby="contact-email-error" @enderror>
                            @error('email', 'contact') <span class="field-error" id="contact-email-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="contact-phone">Teléfono <span class="optional">(opcional)</span></label>
                            <input id="contact-phone" name="phone" type="tel" class="input" value="{{ old('phone') }}"
                                   placeholder="+54 11 5555-0000" maxlength="30" autocomplete="tel"
                                   @error('phone', 'contact') aria-invalid="true" aria-describedby="contact-phone-error" @enderror>
                            @error('phone', 'contact') <span class="field-error" id="contact-phone-error">{{ $message }}</span> @enderror
                        </div>
                        <div class="field">
                            <label for="contact-reason">Motivo</label>
                            <select id="contact-reason" name="reason" class="select" required
                                    @error('reason', 'contact') aria-invalid="true" aria-describedby="contact-reason-error" @enderror>
                                <option value="" disabled @selected(! old('reason'))>Seleccioná un motivo</option>
                                @foreach (\App\Models\ContactMessage::REASONS as $value => $label)
                                    <option value="{{ $value }}" @selected(old('reason') === $value)>{{ $label }}</option>
                                @endforeach
                            </select>
                            @error('reason', 'contact') <span class="field-error" id="contact-reason-error">{{ $message }}</span> @enderror
                        </div>
                    </div>
                    <div class="field">
                        <label for="contact-message">Mensaje</label>
                        <textarea id="contact-message" name="message" class="textarea" rows="5"
                                  placeholder="¿En qué te podemos ayudar?" maxlength="2000" required
                                  @error('message', 'contact') aria-invalid="true" aria-describedby="contact-message-error" @enderror>{{ old('message') }}</textarea>
                        @error('message', 'contact') <span class="field-error" id="contact-message-error">{{ $message }}</span> @enderror
                    </div>
                    <button type="submit" class="btn btn-dark">Enviar mensaje</button>
                </form>
            </div>
        </section>
    </main>

    <footer class="site-footer">
        <div class="container">
            <div class="site-footer-grid">
                <div>
                    <a class="brand" href="{{ route('home') }}"><img src="{{ asset('img/logo.svg') }}" alt=""> TatamiHub</a>
                    <p class="footer-text">Academia Norte entrena personas. TatamiHub organiza la experiencia.</p>
                </div>
                <div>
                    <strong>Academia</strong>
                    <nav class="site-footer-links" aria-label="Academia">
                        <a href="#disciplinas">Disciplinas</a>
                        <a href="#horarios">Horarios</a>
                        <a href="#instructores">Instructores</a>
                    </nav>
                </div>
                <div>
                    <strong>Tu cuenta</strong>
                    <nav class="site-footer-links" aria-label="Cuenta">
                        @auth
                            <a href="{{ route('classes.index') }}">Clases</a>
                            <a href="{{ route('bookings.index') }}">Mis reservas</a>
                        @else
                            <a href="{{ route('login') }}">Ingresar</a>
                        @endauth
                        <a href="#contacto">Contacto</a>
                    </nav>
                </div>
            </div>
            <div class="site-footer-bottom">© {{ now()->year }} Academia Norte · Proyecto académico TatamiHub.</div>
        </div>
    </footer>
</body>
</html>
