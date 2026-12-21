<?php

namespace App\Controllers;

class Landing extends BaseController
{
    protected $helpers = ['form', 'url'];

    public function index()
    {
        $turnstile = new \App\Libraries\Turnstile();
        return view('landing', [
            'title' => 'Smarter Clinics. Better Care.',
            'demoSuccess' => session()->getFlashdata('demo_success'),
            'demoErrors' => session()->getFlashdata('demo_errors') ?? [],
            'turnstileEnabled' => $turnstile->active() && $turnstile->siteKey() !== '',
            'turnstileSiteKey' => $turnstile->siteKey(),
        ]);
    }

    public function requestDemo()
    {
        $redirect = redirect()->to('/#contact');

        if (trim((string) $this->request->getPost('website')) !== '') {
            return $redirect->with('demo_success', 'Thanks for your interest. Our team will be in touch.');
        }

        $turnstile = new \App\Libraries\Turnstile();
        if (! $turnstile->verify((string) $this->request->getPost('cf-turnstile-response'), $this->request->getIPAddress())) {
            return $redirect->withInput()->with('demo_errors', ['Please complete the security check and try again.']);
        }

        $rules = [
            'name' => 'required|max_length[150]',
            'email' => 'required|valid_email|max_length[150]',
            'phone' => 'permit_empty|max_length[30]',
            'clinic' => 'permit_empty|max_length[150]',
        ];
        if (! $this->validate($rules)) {
            return $redirect->withInput()->with('demo_errors', $this->validator->getErrors());
        }

        $name = trim((string) $this->request->getPost('name'));
        $email = strtolower(trim((string) $this->request->getPost('email')));
        $phone = trim((string) $this->request->getPost('phone'));
        $clinic = trim((string) $this->request->getPost('clinic'));
        $safeName = preg_replace('/[\\r\\n]+/', ' ', $name);
        $subject = 'CareVora demo request from ' . $safeName;
        $message = implode("\n", [
            'A new CareVora demo request was submitted.', '',
            'Name: ' . $name,
            'Email: ' . $email,
            'Phone: ' . ($phone !== '' ? $phone : 'Not provided'),
            'Clinic: ' . ($clinic !== '' ? $clinic : 'Not provided'),
        ]);
        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: CareVora <noreply@tickageek.store>',
            'Reply-To: ' . $safeName . ' <' . $email . '>',
        ];

        if (! mail('carevora@tickageek.store', $subject, $message, implode("\r\n", $headers))) {
            log_message('error', 'CareVora demo request email failed: PHP mail() returned false.');
            return $redirect->withInput()->with('demo_errors', ['We could not send your request right now. Please try again.']);
        }

        return $redirect->with('demo_success', 'Thanks for requesting a demo. Our team will contact you soon.');
    }
}
