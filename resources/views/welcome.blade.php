{{-- Public home page, from prototype/index.html. --}}
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @include('layouts.partials.head', ['title' => null, 'styles' => ['auth', 'welcome']])
</head>
<body>
    <main class="welcome-page">
        <header class="welcome-nav">
            <a class="welcome-brand" href="{{ url('/') }}" aria-label="CNAS home">
                <span class="welcome-brand-mark" aria-hidden="true"><x-icon name="mark" /></span>
                <span class="welcome-brand-name">CNAS <span>Clinical Note Analysis System</span></span>
            </a>
            <nav class="welcome-nav-links" aria-label="Account">
                @auth
                    <a href="{{ route('dashboard') }}">Go to dashboard</a>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                    <a href="{{ route('register') }}">Create an account</a>
                @endauth
            </nav>
        </header>

        <section class="welcome-hero" aria-labelledby="welcome-title">
            <div class="welcome-copy">
                <h1 id="welcome-title">Every finding, marked in the note it came from.</h1>
                <p class="welcome-lead">CNAS reads clinical notes and marks the diagnoses, medications, allergies and results it finds. You check each one against the text before it goes into the record.</p>
                <div class="welcome-actions">
                    @auth
                        <a href="{{ route('dashboard') }}" class="btn btn-primary btn-lg">Go to dashboard</a>
                    @else
                        <a href="{{ route('login') }}" class="btn btn-primary btn-lg">Log in</a>
                        <a href="{{ route('register') }}" class="btn btn-secondary btn-lg">Create an account</a>
                    @endauth
                </div>
                <p class="welcome-who">For doctors, nurses and clinic admins. Patients can book visits and see reviewed records once their account is linked at the clinic.</p>
            </div>

            <figure class="welcome-sheet" aria-label="Example of a marked clinical note">
                <figcaption>
                    <strong>Outpatient visit</strong>
                    <span>Patient PT-2024-0891, 12 January</span>
                </figcaption>
                <div class="sheet-text">
                    <p>Complains of <mark class="hl hl-symptom">occasional headaches</mark> over the past 2 months. Denies <mark class="hl hl-symptom is-negated">chest pain</mark> or shortness of breath.</p>
                    <p>Known <mark class="hl hl-diagnosis">type 2 diabetes</mark> and <mark class="hl hl-diagnosis">hypertension</mark>. Mother had <mark class="hl hl-diagnosis is-family">breast cancer</mark>.</p>
                    <p>Allergic to <mark class="hl hl-allergy">penicillin, causes rash and hives</mark>.</p>
                    <p>Continue <mark class="hl hl-medication">Lisinopril 20 mg PO daily</mark> and <mark class="hl hl-medication">Metformin 1000 mg twice daily</mark>.</p>
                    <p><mark class="hl hl-lab">HbA1c 7.2%</mark>, above target. Recheck in 3 months.</p>
                </div>
                <div class="hl-legend">
                    <span><i class="hl-diagnosis"></i>Diagnosis</span>
                    <span><i class="hl-medication"></i>Medication</span>
                    <span><i class="hl-allergy"></i>Allergy</span>
                    <span><i class="hl-symptom"></i>Symptom</span>
                    <span><i class="hl-lab"></i>Lab result</span>
                    <span><i class="dashed"></i>Not about this patient</span>
                </div>
            </figure>
        </section>

        <footer class="welcome-footer">
            A software engineering course project. All patients and notes shown are fictional.
        </footer>
    </main>
</body>
</html>
