<?php
declare(strict_types=1);

use Kral\Infrastructure\Http\JsonTransport;

final class FakeJsonTransport implements JsonTransport
{
    public array $requests = [];
    public function __construct(private array $responses) {}

    public function request(string $method, string $url, array $headers, ?array $payload = null): array
    {
        $this->requests[] = ['method' => $method, 'url' => $url, 'headers' => $headers, 'payload' => $payload];
        $response = array_shift($this->responses);
        if ($response instanceof Throwable) {
            throw $response;
        }
        if (!is_array($response)) {
            throw new RuntimeException('Fake transport has no response fixture.');
        }
        return $response;
    }
}

--- C:\Users\salih\Desktop\projeler\KRAL\docs\model-integration\byteplus-wan.md contents: ---
[Reading 49 lines from start (total: 49 lines, 0 remaining)]

# BytePlus Seedance and Alibaba Wan adapters — 2026-12-10

## Status
- PHP adapters implemented behind VideoProvider contract.
- No credentials loaded, no external requests made, no provider activated.
- Seedance 2.5 and Wan 3.0 manifests are disabled candidates with unverified commercial terms and tariffs.
- Contract tests use a fake transport; they do not contact provider services.

## BytePlus ModelArk
- API base URL default: https://ark.ap-southeast.bytepluses.com/api/v3
- Create: POST /contents/generations/tasks
- Query: GET /contents/generations/tasks/{task_id}
- Auth: Bearer API key.
- Text content block: {type: text, text: prompt}.
- Image-to-video first-frame content block: image_url with role first_frame; media URL must match an offer-specific allowlist.
- Adapter maps id to external task ID and status/content.video_url to normalized provider status.
- No cancel endpoint or callback signature support has been enabled; callbacks are always treated as untrusted.
- Ambiguous submit timeout/accepted response without task ID returns acceptanceUnknown; caller must not retry blindly.
- Official quick start: https://docs.byteplus.com/en/docs/modelark/quick-start?redirect=1
- Official task creation: https://docs.byteplus.com/en/docs/ModelArk/create-video-generation-task-api
- Official task retrieval: https://docs.byteplus.com/en/docs/ModelArk/retrieve-video-generation-task

## Alibaba Model Studio Wan 3.0
- Base URL must be a documented workspace/region host; Singapore example: https://{WorkspaceId}.ap-southeast-1.maas.aliyuncs.com
- Create: POST /api/v1/services/aigc/video-generation/video-synthesis
- Header: X-DashScope-Async: enable
- Query: GET /api/v1/tasks/{task_id}
- Auth: Bearer DashScope API key.
- Request fields: model, input.prompt, optional input.media, parameters.resolution/ratio/duration.
- Status mapping: PENDING -> queued; RUNNING -> running; SUCCEEDED -> succeeded; FAILED -> failed; CANCELED -> cancelled; UNKNOWN -> review_required.
- Result video_url is temporary (official docs state 24 hours); transfer to KRAL private storage must be implemented before production delivery.
- Media URL host must be explicitly listed in the server-side offer allowlist. User-supplied arbitrary URLs are rejected.
- Cancel and trusted callback support are not implemented.
- Official API reference: https://www.alibabacloud.com/help/en/model-studio/wan3-video-generation-api-reference/

## Commercial and release conditions
1. Verify current model ID/version, regional availability, pricing and usage limits against the authenticated provider account.
2. Verify commercial output rights, resale terms, safety policy and data retention.
3. Verify each tariff with a dated official source and configure an approved tariff version.
4. Configure dedicated credentials in KRAL environment; do not add keys to repository.
5. Test with fake transport, then authorized sandbox/pilot with a hard budget.
6. Only after quality/cost/license approval, enable the offer through an audited admin action.

## Contract test coverage
- BytePlus submit and poll request/response mapping.
- Wan async header, submit and poll mapping.
- Ambiguous provider acceptance is represented explicitly.
- BytePlus API host is allowlisted.
- No live provider API calls are made by the tests.