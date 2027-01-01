<?php

return [
    'brand' => 'Ghiras',
    'slogan' => 'Your child is in safe hands',
    'greeting' => 'Hello :name,',
    'open' => 'Go to Ghiras',
    'regards' => 'Kind regards,',
    'team' => 'The Ghiras team',
    'contact' => 'Contact us:',
    'whatsapp' => 'WhatsApp',
    'facebook' => 'Facebook',
    'instagram' => 'Instagram',
    'automated' => 'This is an automated message from Ghiras, please do not reply to it.',
    'code_valid' => 'The code is valid for :minutes minutes. Do not share it with anyone.',

    'verify' => [
        'subject' => 'Ghiras - Your email verification code',
        'heading' => 'Verify your email',
        'intro' => 'Thank you for signing up to Ghiras. To finish creating your account, enter this code:',
        'ignore' => 'If you did not create an account, you can ignore this message.',
    ],

    'reset' => [
        'subject' => 'Ghiras - Your password reset code',
        'heading' => 'Reset your password',
        'intro' => 'We received a request to change the password of your account. Use this code to continue:',
        'ignore' => 'If you did not ask to change your password, ignore this message and your account stays as it is.',
    ],

    'license' => [
        'subject' => 'Ghiras - Your nursery license is about to expire',
        'heading' => 'Your nursery license is about to expire',
        'intro' => 'This is a reminder that your nursery license is about to expire.',
        'nursery' => 'Nursery:',
        'number' => 'License number:',
        'expiry' => 'Expiry date:',
        'left' => 'Days left:',
        'renew' => 'Please renew the license and upload it to the platform before this date.',
    ],

    'nursery' => [
        'approved' => [
            'subject' => 'Ghiras - Your nursery was approved',
            'heading' => 'Your nursery was approved',
            'body' => 'We are happy to tell you that :name has been approved on Ghiras.',
        ],
        'rejected' => [
            'subject' => 'Ghiras - Your nursery request was rejected',
            'heading' => 'Nursery registration request',
            'body' => 'We are sorry to tell you that the registration request of :name was rejected.',
        ],
        'suspended' => [
            'subject' => 'Ghiras - Your nursery was suspended',
            'heading' => 'Your nursery was suspended',
            'body' => ':name has been suspended for now. Please contact the platform administration with any questions.',
        ],
        'activated' => [
            'subject' => 'Ghiras - Your nursery was reactivated',
            'heading' => 'Your nursery was reactivated',
            'body' => 'We are happy to tell you that :name has been reactivated.',
        ],
        'reason' => 'Reason:',
    ],

    'ticket' => [
        'decision_subject' => 'Ghiras - Cancellation request decision #:id',
        'update_subject' => 'Ghiras - Update on your ticket #:id',
        'decision_heading' => 'Cancellation request decision',
        'update_heading' => 'Update on your ticket',
        'approved' => 'Your cancellation request number :id was approved.',
        'rejected' => 'We are sorry to tell you that your cancellation request number :id was rejected.',
        'refund' => 'A refund of :amount JOD has been recorded.',
        'no_refund' => 'There is no refund for this request.',
        'updated' => 'Your ticket number :id was updated. Its status is now: :status',
        'status' => ['open' => 'Open', 'in_progress' => 'In progress', 'closed' => 'Closed'],
        'text' => 'Ticket text:',
        'reply' => 'Administration reply:',
    ],
];
