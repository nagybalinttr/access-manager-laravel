<?php

use App\Modules\LegacyImport\Actions\PlanLegacyImport;
use App\Modules\LegacyImport\Data\ImportPlan;
use App\Modules\LegacyImport\Data\LegacyData;

beforeEach(function () {
    $this->key = random_bytes(32);
    config(['legacy.secret_key' => bin2hex($this->key)]);
});

function legacyUser(int $id, string $username, string $email = '', string $firstname = '', string $lastname = ''): array
{
    return compact('id', 'username', 'firstname', 'lastname', 'email') + ['reg_date' => '2018-04-04 13:30:54'];
}

function legacySecret(int $id, int $cid, string $title, string $password = 'p4ss', string $comment = ''): array
{
    [$fields, $value] = legacyFields([
        ['name' => 'felhasználó név', 'type' => 'text', 'value' => 'user'.$id],
        ['name' => 'jelszó', 'type' => 'password', 'value' => $password],
    ], test()->key);

    return ['id' => $id, 'cid' => $cid, 'title' => htmlentities($title, ENT_QUOTES), 'fields' => $fields, 'value' => $value, 'comment' => htmlentities($comment, ENT_QUOTES)];
}

/**
 * @param  array<string, string>  $emails
 */
function planImport(array $users, array $categories = [], array $secrets = [], array $emails = []): ImportPlan
{
    return app(PlanLegacyImport::class)->handle(new LegacyData($users, $categories, $secrets), $emails);
}

it('plans the users, categories, and secrets of valid legacy data', function () {
    $plan = planImport(
        [legacyUser(1, 'sirius', 'Sirius@Example.com', 'Kov&aacute;cs', 'P&eacute;ter'), legacyUser(2, 'remus', 'remus@example.com')],
        [['id' => 10, 'uid' => 1, 'name' => 'Email címek'], ['id' => 11, 'uid' => 2, 'name' => 'Email címek']],
        [legacySecret(100, 10, 'Privát email', 'titok', 'Megjegyzés & co.')],
    );

    expect($plan->errors)->toBe([])
        ->and($plan->warnings)->toBe([])
        ->and($plan->users)->toHaveCount(2)
        ->and($plan->users[0])->toMatchArray(['legacyId' => 1, 'name' => 'Kovács Péter', 'email' => 'sirius@example.com', 'registeredAt' => '2018-04-04 13:30:54'])
        ->and($plan->users[1]->name)->toBe('remus')
        ->and($plan->categories)->toHaveCount(2)
        ->and($plan->categories[0])->toMatchArray(['legacyId' => 10, 'legacyUserId' => 1, 'name' => 'Email címek'])
        ->and($plan->secrets)->toHaveCount(1)
        ->and($plan->secrets[0])->toMatchArray([
            'legacyId' => 100,
            'legacyCategoryId' => 10,
            'title' => 'Privát email',
            'username' => 'user100',
            'password' => 'titok',
            'notes' => 'Megjegyzés & co.',
        ]);
});

it('needs an email address for every user', function () {
    $plan = planImport([legacyUser(1, 'sirius')]);

    expect($plan->hasErrors())->toBeTrue()
        ->and($plan->errors)->toBe(['users #1 (sirius): has no email address; give one with --email=sirius:<address>.']);
});

it('takes the email address of a user from the --email option', function () {
    $plan = planImport([legacyUser(1, 'sirius'), legacyUser(2, 'remus', 'old@invalid')], emails: [
        'sirius' => 'Sirius@Example.com',
        'remus' => 'remus@example.com',
    ]);

    expect($plan->errors)->toBe([])
        ->and(array_column(array_map(fn ($user) => (array) $user, $plan->users), 'email'))
        ->toBe(['sirius@example.com', 'remus@example.com']);
});

it('rejects an --email option for an unknown user', function () {
    $plan = planImport([legacyUser(1, 'sirius', 'sirius@example.com')], emails: ['nobody' => 'nobody@example.com']);

    expect($plan->errors)->toBe(['--email: there is no legacy user "nobody".']);
});

it('rejects invalid and repeated email addresses', function () {
    $plan = planImport([
        legacyUser(1, 'sirius', 'not-an-email'),
        legacyUser(2, 'remus', 'remus@example.com'),
        legacyUser(3, 'remus2', 'REMUS@example.com'),
    ]);

    expect($plan->errors)->toBe([
        'users #1 (sirius): the email address is not valid; give one with --email=sirius:<address>.',
        'users #3 (remus2): has the same email address as users #2.',
    ]);
});

it('leaves out categories and secrets without an owner, with a warning', function () {
    $plan = planImport(
        [legacyUser(1, 'sirius', 'sirius@example.com')],
        [['id' => 10, 'uid' => 1, 'name' => 'Own'], ['id' => 11, 'uid' => 99, 'name' => 'Orphan']],
        [legacySecret(100, 10, 'Kept'), legacySecret(101, 11, 'In orphan category'), legacySecret(102, 77, 'No category')],
    );

    expect($plan->errors)->toBe([])
        ->and($plan->warnings)->toBe([
            'categories #11: left out, its user #99 does not exist.',
            'passwords #101: left out with its category #11.',
            'passwords #102: left out, its category #77 does not exist.',
        ])
        ->and($plan->categories)->toHaveCount(1)
        ->and($plan->secrets)->toHaveCount(1);
});

it('rejects two categories with the same name for one user', function () {
    $plan = planImport(
        [legacyUser(1, 'sirius', 'sirius@example.com')],
        [['id' => 10, 'uid' => 1, 'name' => 'FTP'], ['id' => 11, 'uid' => 1, 'name' => 'FTP ']],
    );

    expect($plan->errors)->toBe(['categories #11: has the same name as categories #10 of the same user.']);
});

it('imports a secret without a password field with an empty password and a warning', function () {
    $secret = legacySecret(100, 10, 'Insurance');
    [$secret['fields'], $secret['value']] = legacyFields([
        ['name' => 'Kotvenyszam', 'type' => 'text', 'value' => '12345'],
    ], $this->key);

    $plan = planImport([legacyUser(1, 'sirius', 'sirius@example.com')], [['id' => 10, 'uid' => 1, 'name' => 'FTP']], [$secret]);

    expect($plan->errors)->toBe([])
        ->and($plan->warnings)->toBe(['passwords #100: no password field; imported with an empty password, every field is in the notes.'])
        ->and($plan->secrets[0])->toMatchArray(['password' => '', 'username' => null, 'notes' => 'Kotvenyszam: 12345']);
});

it('reports secrets that cannot be converted by their legacy id only', function () {
    $tooLong = legacySecret(100, 10, 'Too long');
    [$tooLong['fields'], $tooLong['value']] = legacyFields([
        ['name' => 'password', 'type' => 'password', 'value' => 'very-private-value'.str_repeat('x', 300)],
    ], $this->key);

    $wrongKey = legacySecret(101, 10, 'Wrong key');
    [$wrongKey['fields'], $wrongKey['value']] = legacyFields([
        ['name' => 'password', 'type' => 'password', 'value' => 'very-private-value'],
    ], random_bytes(32));

    $plan = planImport([legacyUser(1, 'sirius', 'sirius@example.com')], [['id' => 10, 'uid' => 1, 'name' => 'FTP']], [$tooLong, $wrongKey]);

    expect($plan->errors)->toBe([
        'passwords #100: password longer than 255 characters.',
        'passwords #101: The decrypted value is not valid JSON: wrong LEGACY_SECRET_KEY or damaged data.',
    ])
        ->and($plan->secrets)->toBe([]);
});
