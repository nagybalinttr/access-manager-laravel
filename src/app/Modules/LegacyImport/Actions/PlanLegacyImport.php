<?php

namespace App\Modules\LegacyImport\Actions;

use App\Modules\LegacyImport\Data\ImportPlan;
use App\Modules\LegacyImport\Data\LegacyData;
use App\Modules\LegacyImport\Data\PlannedCategory;
use App\Modules\LegacyImport\Data\PlannedSecret;
use App\Modules\LegacyImport\Data\PlannedUser;
use App\Modules\LegacyImport\Encryption\LegacyDecrypter;
use App\Modules\LegacyImport\Exceptions\LegacyDataException;
use App\Modules\LegacyImport\Mapping\SecretFieldsMapper;
use Illuminate\Support\Str;

/**
 * Converts the legacy rows to the new model without writing anything:
 * the result is the report of a dry run and the input of the import.
 */
class PlanLegacyImport
{
    /** The limit of CategoryRequest. */
    private const MAX_CATEGORY_NAME = 150;

    /** @var list<string> */
    private array $errors = [];

    /** @var list<string> */
    private array $warnings = [];

    public function __construct(
        private readonly LegacyDecrypter $decrypter,
        private readonly SecretFieldsMapper $mapper,
    ) {}

    /**
     * @param  array<string, string>  $emails  Email address by legacy username,
     *                                         for users who have none (or a wrong one).
     */
    public function handle(LegacyData $data, array $emails = []): ImportPlan
    {
        $this->errors = [];
        $this->warnings = [];

        $users = $this->planUsers($data, $emails);
        [$categories, $skippedCategoryIds] = $this->planCategories($data);
        $secrets = $this->planSecrets($data, $skippedCategoryIds);

        return new ImportPlan($users, $categories, $secrets, $this->errors, $this->warnings);
    }

    /**
     * @param  array<string, string>  $emails
     * @return list<PlannedUser>
     */
    private function planUsers(LegacyData $data, array $emails): array
    {
        $usernames = array_column($data->users, 'username');

        foreach (array_keys($emails) as $username) {
            if (! in_array((string) $username, $usernames, true)) {
                $this->errors[] = "--email: there is no legacy user \"{$username}\".";
            }
        }

        $users = [];
        $userIdByEmail = [];

        foreach ($data->users as $row) {
            $label = "users #{$row['id']} ({$row['username']})";
            $email = Str::lower(trim($emails[$row['username']] ?? LegacyDecrypter::decodeText($row['email'])));

            if ($email === '') {
                $this->errors[] = "{$label}: has no email address; give one with --email={$row['username']}:<address>.";

                continue;
            }

            if (filter_var($email, FILTER_VALIDATE_EMAIL) === false || mb_strlen($email) > 255) {
                $this->errors[] = "{$label}: the email address is not valid; give one with --email={$row['username']}:<address>.";

                continue;
            }

            if (isset($userIdByEmail[$email])) {
                $this->errors[] = "{$label}: has the same email address as users #{$userIdByEmail[$email]}.";

                continue;
            }

            $userIdByEmail[$email] = $row['id'];

            $name = trim(LegacyDecrypter::decodeText(trim($row['firstname']).' '.trim($row['lastname'])));

            $users[] = new PlannedUser(
                legacyId: $row['id'],
                name: Str::limit($name !== '' ? $name : $row['username'], 255, ''),
                email: $email,
                registeredAt: $row['reg_date'],
            );
        }

        return $users;
    }

    /**
     * @return array{list<PlannedCategory>, array<int, true>}
     */
    private function planCategories(LegacyData $data): array
    {
        $userIds = array_flip(array_column($data->users, 'id'));
        $categories = [];
        $skipped = [];
        $categoryIdByName = [];

        foreach ($data->categories as $row) {
            $label = "categories #{$row['id']}";
            $name = trim($row['name']);

            if (! isset($userIds[$row['uid']])) {
                $this->warnings[] = "{$label}: left out, its user #{$row['uid']} does not exist.";
                $skipped[$row['id']] = true;

                continue;
            }

            if ($name === '' || mb_strlen($name) > self::MAX_CATEGORY_NAME) {
                $this->errors[] = "{$label}: the name is empty or longer than ".self::MAX_CATEGORY_NAME.' characters.';

                continue;
            }

            $key = $row['uid']."\0".$name;

            if (isset($categoryIdByName[$key])) {
                $this->errors[] = "{$label}: has the same name as categories #{$categoryIdByName[$key]} of the same user.";

                continue;
            }

            $categoryIdByName[$key] = $row['id'];
            $categories[] = new PlannedCategory($row['id'], $row['uid'], $name);
        }

        return [$categories, $skipped];
    }

    /**
     * @param  array<int, true>  $skippedCategoryIds
     * @return list<PlannedSecret>
     */
    private function planSecrets(LegacyData $data, array $skippedCategoryIds): array
    {
        $categoryIds = array_flip(array_column($data->categories, 'id'));
        $secrets = [];

        foreach ($data->secrets as $row) {
            $label = "passwords #{$row['id']}";

            if (! isset($categoryIds[$row['cid']])) {
                $this->warnings[] = "{$label}: left out, its category #{$row['cid']} does not exist.";

                continue;
            }

            if (isset($skippedCategoryIds[$row['cid']])) {
                $this->warnings[] = "{$label}: left out with its category #{$row['cid']}.";

                continue;
            }

            $title = trim(LegacyDecrypter::decodeText($row['title']));

            if ($title === '' || mb_strlen($title) > 255) {
                $this->errors[] = "{$label}: the title is empty or longer than 255 characters.";

                continue;
            }

            try {
                $fields = $this->decrypter->decryptFields($row['fields'], $row['value']);
                $mapped = $this->mapper->map($fields, LegacyDecrypter::decodeText($row['comment']));
            } catch (LegacyDataException $exception) {
                $this->errors[] = "{$label}: {$exception->getMessage()}";

                continue;
            }

            if ($mapped['password'] === null) {
                $this->warnings[] = "{$label}: no password field; imported with an empty password, every field is in the notes.";
            }

            $secrets[] = new PlannedSecret(
                legacyId: $row['id'],
                legacyCategoryId: $row['cid'],
                title: $title,
                username: $mapped['username'],
                password: $mapped['password'] ?? '',
                notes: $mapped['notes'],
            );
        }

        return $secrets;
    }
}
