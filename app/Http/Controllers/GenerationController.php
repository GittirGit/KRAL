<?php
declare(strict_types=1);

namespace Kral\Http\Controllers;

use DomainException;
use Kral\Application\Generation\SubmitGeneration;
use Kral\Infrastructure\Security\CsrfToken;
use Kral\Infrastructure\Security\SessionAuthenticator;
use PDO;
use Throwable;

final class GenerationController
{
    public function __construct(
        private readonly PDO $pdo,
        private readonly SessionAuthenticator $sessions
    ) {}

    public function submit(): never
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store, private');
        header('X-Content-Type-Options: nosniff');

        $correlationId = bin2hex(random_bytes(12));
        $respond = static function (int $status, array $payload) use ($correlationId): never {
            http_response_code($status);
            echo json_encode(
                ['status' => $status, 'correlation_id' => $correlationId] + $payload,
                JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE
            );
            exit;
        };

        if (strtoupper((string)($_SERVER['REQUEST_METHOD'] ?? '')) !== 'POST') {
            header('Allow: POST');
            $respond(405, ['error'=>['code'=>'method_not_allowed','message'=>'Yalnız POST desteklenir.']]);
        }
        $contentType = strtolower(trim(explode(';',(string)($_SERVER['CONTENT_TYPE'] ?? ''))[0]));
        if ($contentType !== 'application/json') {
            $respond(415, ['error'=>['code'=>'unsupported_media_type','message'=>'JSON içerik türü gereklidir.']]);
        }
        $fetchSite = strtolower((string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? ''));
        if ($fetchSite === 'cross-site') {
            $respond(403, ['error'=>['code'=>'cross_site_request_blocked','message'=>'İstek kaynağı kabul edilmedi.']]);
        }
        $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? null;
        if (!CsrfToken::validate(is_string($token) ? $token : null)) {
            $respond(419, ['error'=>['code'=>'csrf_failed','message'=>'Güvenlik doğrulaması başarısız.']]);
        }

        $userId = $this->sessions->userId();
        if ($userId === null) {
            $respond(401, ['error'=>['code'=>'authentication_required','message'=>'Devam etmek için giriş yapın.']]);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }

        $length = (int)($_SERVER['CONTENT_LENGTH'] ?? 0);
        if ($length > 16384) {
            $respond(413, ['error'=>['code'=>'request_too_large','message'=>'İstek boyutu sınırı aşıldı.']]);
        }
        $raw = file_get_contents('php://input', false, null, 0, 16385);
        if (!is_string($raw) || strlen($raw) > 16384) {
            $respond(413, ['error'=>['code'=>'request_too_large','message'=>'İstek boyutu sınırı aşıldı.']]);
        }
        try {
            $body = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            $respond(400, ['error'=>['code'=>'invalid_json','message'=>'JSON gövdesi geçersiz.']]);
        }
        if (!is_array($body)
            || !is_string($body['quote_id'] ?? null)
            || !preg_match('/^[A-Za-z0-9_-]{26}$/',$body['quote_id'])
            || !is_string($body['client_request_id'] ?? null)
            || !preg_match('/^[A-Za-z0-9_-]{16,100}$/',$body['client_request_id'])
            || ($body['confirm'] ?? null) !== true) {
            $respond(422, ['error'=>['code'=>'invalid_submission','message'=>'Teklif, istek kimliği ve açık onay gereklidir.']]);
        }

        try {
            $result = (new SubmitGeneration($this->pdo))->submit(
                $userId,
                $body['quote_id'],
                $body['client_request_id'],
                true
            );
            $respond(202, [
                'job_id'=>$result->publicId,
                'state'=>$result->state,
                'reserved_credit_units'=>$result->reservedUnits,
                'replayed'=>$result->replayed
            ]);
        } catch (DomainException $error) {
            $respond(409, ['error'=>['code'=>'generation_conflict','message'=>$error->getMessage()]]);
        } catch (Throwable) {
            $respond(503, ['error'=>['code'=>'generation_unavailable','message'=>'İş şu anda kabul edilemiyor. Tekrar deneyin.']]);
        }
    }
}
