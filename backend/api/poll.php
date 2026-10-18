<?php

require_once __DIR__ . '/../config/database.php';

$config = require __DIR__ . '/../config/app.php';
Database::init($config['database']);

header('Content-Type: application/json; charset=utf-8');

try {

    $db = Database::getConnection();

    /*
    |--------------------------------------------------------------------------
    | CREATE / GET VOTER TOKEN
    |--------------------------------------------------------------------------
    */

    $cookieName = 'news4nepal_voter';

    if (
        isset($_COOKIE[$cookieName]) &&
        is_string($_COOKIE[$cookieName]) &&
        preg_match('/^[a-f0-9]{64}$/', $_COOKIE[$cookieName])
    ) {

        $voterToken = $_COOKIE[$cookieName];

    } else {

        $voterToken = bin2hex(random_bytes(32));

        setcookie($cookieName, $voterToken, [
            'expires' => time() + (60 * 60 * 24 * 365),
            'path' => '/',
            'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
            'httponly' => true,
            'samesite' => 'Lax'
        ]);
    }

    /*
    |--------------------------------------------------------------------------
    | HASH VOTER TOKEN
    |--------------------------------------------------------------------------
    */

    $voterHash = hash('sha256', $voterToken);


    /*
    |--------------------------------------------------------------------------
    | SUBMIT VOTE
    |--------------------------------------------------------------------------
    */

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {

        $input = json_decode(
            file_get_contents('php://input'),
            true
        );

        $pollId = isset($input['poll_id'])
            ? (int)$input['poll_id']
            : 0;

        $optionId = isset($input['option_id'])
            ? (int)$input['option_id']
            : 0;


        /*
        |--------------------------------------------------------------------------
        | VALIDATE INPUT
        |--------------------------------------------------------------------------
        */

        if ($pollId <= 0 || $optionId <= 0) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid poll or option.'
            ]);

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK POLL
        |--------------------------------------------------------------------------
        */

        $stmt = $db->prepare("
            SELECT id
            FROM polls
            WHERE id = :poll_id
              AND status = 'active'
            LIMIT 1
        ");

        $stmt->execute([
            ':poll_id' => $pollId
        ]);

        $poll = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$poll) {

            http_response_code(404);

            echo json_encode([
                'success' => false,
                'message' => 'Poll is not active.'
            ]);

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK OPTION BELONGS TO POLL
        |--------------------------------------------------------------------------
        */

        $stmt = $db->prepare("
            SELECT id
            FROM poll_options
            WHERE id = :option_id
              AND poll_id = :poll_id
            LIMIT 1
        ");

        $stmt->execute([
            ':option_id' => $optionId,
            ':poll_id' => $pollId
        ]);

        $option = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$option) {

            http_response_code(400);

            echo json_encode([
                'success' => false,
                'message' => 'Invalid poll option.'
            ]);

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | CHECK WHETHER THIS VOTER ALREADY VOTED
        |--------------------------------------------------------------------------
        */

        $stmt = $db->prepare("
            SELECT id
            FROM poll_votes
            WHERE poll_id = :poll_id
              AND voter_hash = :voter_hash
            LIMIT 1
        ");

        $stmt->execute([
            ':poll_id' => $pollId,
            ':voter_hash' => $voterHash
        ]);

        $existingVote = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($existingVote) {

            http_response_code(409);

            echo json_encode([
                'success' => false,
                'already_voted' => true,
                'message' => 'You have already voted in this poll.'
            ]);

            exit;
        }


        /*
        |--------------------------------------------------------------------------
        | SAVE VOTE
        |--------------------------------------------------------------------------
        */

        try {

            $stmt = $db->prepare("
                INSERT INTO poll_votes
                    (poll_id, option_id, voter_hash)
                VALUES
                    (:poll_id, :option_id, :voter_hash)
            ");

            $stmt->execute([
                ':poll_id' => $pollId,
                ':option_id' => $optionId,
                ':voter_hash' => $voterHash
            ]);

        } catch (PDOException $e) {

            /*
             * The UNIQUE KEY also protects against two requests
             * arriving at almost exactly the same time.
             */

            if ((int)$e->errorInfo[1] === 1062) {

                http_response_code(409);

                echo json_encode([
                    'success' => false,
                    'already_voted' => true,
                    'message' => 'You have already voted in this poll.'
                ]);

                exit;
            }

            throw $e;
        }


        /*
        |--------------------------------------------------------------------------
        | SUCCESS
        |--------------------------------------------------------------------------
        */

        echo json_encode([
            'success' => true,
            'already_voted' => false,
            'message' => 'Your vote has been recorded.'
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | GET ACTIVE POLL
    |--------------------------------------------------------------------------
    */

    $stmt = $db->query("
        SELECT id, question, slug
        FROM polls
        WHERE status = 'active'
        ORDER BY created_at DESC
        LIMIT 1
    ");

    $poll = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$poll) {

        echo json_encode([
            'success' => true,
            'poll' => null
        ]);

        exit;
    }


    /*
    |--------------------------------------------------------------------------
    | CHECK IF CURRENT VISITOR ALREADY VOTED
    |--------------------------------------------------------------------------
    */

    $stmt = $db->prepare("
        SELECT id
        FROM poll_votes
        WHERE poll_id = :poll_id
          AND voter_hash = :voter_hash
        LIMIT 1
    ");

    $stmt->execute([
        ':poll_id' => $poll['id'],
        ':voter_hash' => $voterHash
    ]);

    $alreadyVoted = (bool)$stmt->fetch(PDO::FETCH_ASSOC);


    /*
    |--------------------------------------------------------------------------
    | GET OPTIONS + VOTE COUNTS
    |--------------------------------------------------------------------------
    */

    $stmt = $db->prepare("
        SELECT
            po.id,
            po.label,
            po.sort_order,
            COUNT(pv.id) AS votes
        FROM poll_options po

        LEFT JOIN poll_votes pv
            ON pv.option_id = po.id

        WHERE po.poll_id = :poll_id

        GROUP BY
            po.id,
            po.label,
            po.sort_order

        ORDER BY po.sort_order ASC
    ");

    $stmt->execute([
        ':poll_id' => $poll['id']
    ]);

    $options = $stmt->fetchAll(PDO::FETCH_ASSOC);

    $totalVotes = 0;

    foreach ($options as &$option) {

        $option['id'] = (int)$option['id'];

        $option['votes'] = (int)$option['votes'];

        $totalVotes += $option['votes'];
    }

    unset($option);


    /*
    |--------------------------------------------------------------------------
    | RETURN POLL
    |--------------------------------------------------------------------------
    */

    echo json_encode([
        'success' => true,

        'poll' => [
            'id' => (int)$poll['id'],
            'question' => $poll['question'],
            'slug' => $poll['slug'],
            'total_votes' => $totalVotes,
            'already_voted' => $alreadyVoted,
            'options' => $options
        ]
    ]);

} catch (Throwable $e) {

    http_response_code(500);

    echo json_encode([
        'success' => false,
        'message' => $e->getMessage(),
        'file' => basename($e->getFile()),
        'line' => $e->getLine()
    ]);
}