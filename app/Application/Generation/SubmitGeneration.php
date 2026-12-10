<?php
declare(strict_types=1);

namespace Kral\Application\Generation;

use DomainException;
use PDO;
use PDOException;
use RuntimeException;
use Throwable;

final readonly class GenerationSubmission
{
    public function __construct(
        public int $jobId,
        public string $publicId,
        public string $state,
        public int $reservedUnits,
        public bool $replayed
    ) {}
}

final class SubmitGeneration
{
    public function __construct(private readonly PDO $pdo) {}

    public function submit(int $userId, string $quotePublicId, string $clientRequestKey, bool $confirmed): GenerationSubmission
    {
        if ($userId < 1 || !preg_match('/^[A-Za-z0-9_-]{16,100}$/', $quotePublicId)
            || !preg_match('/^[A-Za-z0-9_-]{16,100}$/', $clientRequestKey) || !$confirmed) {
            throw new DomainException('Generation submission confirmation or identifiers are invalid.');
        }
        if ($this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new RuntimeException('Generation submission requires the KRAL MariaDB transaction contract.');
        }
        if ($this->pdo->inTransaction()) {
            throw new RuntimeException('Generation submission must own its database transaction.');
        }

        $this->pdo->beginTransaction();
        try {
            $existing = $this->pdo->prepare(
                'SELECT id,public_id,state,reserved_units,quote_id FROM jobs WHERE user_id=:user_id AND client_request_key=:request_key LIMIT 1'
            );
            $existing->execute(['user_id'=>$userId,'request_key'=>$clientRequestKey]);
            $prior = $existing->fetch(PDO::FETCH_ASSOC);
            if (is_array($prior)) {
                $quote = $this->pdo->prepare('SELECT id FROM quotes WHERE public_id=:public_id AND user_id=:user_id');
                $quote->execute(['public_id'=>$quotePublicId,'user_id'=>$userId]);
                $quoteId = $quote->fetchColumn();
                if (!is_numeric($quoteId) || (int)$quoteId !== (int)$prior['quote_id']) {
                    throw new DomainException('Idempotency key was already used for another quote.');
                }
                $this->pdo->commit();
                return new GenerationSubmission((int)$prior['id'],(string)$prior['public_id'],(string)$prior['state'],(int)$prior['reserved_units'],true);
            }

            $quoteQuery = $this->pdo->prepare(
                "SELECT q.id,q.public_id,q.user_id,q.offer_id,q.tariff_id,q.normalized_input_hash,q.params_json,
                        q.sale_credit_units,q.expires_at,q.used_at,mo.model_id,mo.provider_id,mo.enabled AS offer_enabled,
                        m.status AS model_status,p.enabled AS provider_enabled
                 FROM quotes q
                 INNER JOIN model_offers mo ON mo.id=q.offer_id
                 INNER JOIN models m ON m.id=mo.model_id
                 INNER JOIN providers p ON p.id=mo.provider_id
                 WHERE q.public_id=:public_id AND q.user_id=:user_id
                 FOR UPDATE"
            );
            $quoteQuery->execute(['public_id'=>$quotePublicId,'user_id'=>$userId]);
            $quote = $quoteQuery->fetch(PDO::FETCH_ASSOC);
            if (!is_array($quote)) throw new DomainException('Quote was not found for this account.');

            // Re-check after acquiring the quote lock: a parallel request with the same
            // idempotency key may have committed while this request waited for the lock.
            $concurrent = $this->pdo->prepare(
                'SELECT id,public_id,state,reserved_units,quote_id FROM jobs WHERE user_id=:user_id AND client_request_key=:request_key LIMIT 1'
            );
            $concurrent->execute(['user_id'=>$userId,'request_key'=>$clientRequestKey]);
            $concurrentJob = $concurrent->fetch(PDO::FETCH_ASSOC);
            if (is_array($concurrentJob)) {
                if ((int)$concurrentJob['quote_id'] !== (int)$quote['id']) {
                    throw new DomainException('Idempotency key was already used for another quote.');
                }
                $this->pdo->commit();
                return new GenerationSubmission((int)$concurrentJob['id'],(string)$concurrentJob['public_id'],(string)$concurrentJob['state'],(int)$concurrentJob['reserved_units'],true);
            }
            if ($quote['used_at'] !== null) throw new DomainException('Quote has already been used.');
            if (strtotime((string)$quote['expires_at'].' UTC') <= time()) throw new DomainException('Quote has expired.');
            if ((int)$quote['offer_enabled'] !== 1 || (string)$quote['model_status'] !== 'active' || (int)$quote['provider_enabled'] !== 1) {
                throw new DomainException('Selected model offer is not enabled for production.');
            }

            $units = (int)$quote['sale_credit_units'];
            if ($units < 1) throw new DomainException('Quote credit amount is invalid.');

            $walletQuery = $this->pdo->prepare('SELECT available_units,reserved_units FROM wallets WHERE user_id=:user_id FOR UPDATE');
            $walletQuery->execute(['user_id'=>$userId]);
            $wallet = $walletQuery->fetch(PDO::FETCH_ASSOC);
            if (!is_array($wallet)) throw new DomainException('Wallet is not initialized for this account.');
            if ((int)$wallet['available_units'] < $units) throw new DomainException('Insufficient available credits.');

            $publicId = strtoupper(substr(bin2hex(random_bytes(16)),0,26));
            $requestHash = hash('sha256',(string)$quote['normalized_input_hash']);
            $insertJob = $this->pdo->prepare(
                "INSERT INTO jobs(public_id,user_id,quote_id,client_request_key,model_id,offer_id,tariff_id,state,state_version,request_hash,reserved_units,charged_units)
                 VALUES(:public_id,:user_id,:quote_id,:request_key,:model_id,:offer_id,:tariff_id,'reserved',1,:request_hash,:units,0)"
            );
            $insertJob->execute([
                'public_id'=>$publicId,'user_id'=>$userId,'quote_id'=>(int)$quote['id'],'request_key'=>$clientRequestKey,
                'model_id'=>(int)$quote['model_id'],'offer_id'=>(int)$quote['offer_id'],'tariff_id'=>(int)$quote['tariff_id'],
                'request_hash'=>$requestHash,'units'=>$units
            ]);
            $jobId=(int)$this->pdo->lastInsertId();

            $updateWallet=$this->pdo->prepare(
                'UPDATE wallets SET available_units=available_units-:units_out,reserved_units=reserved_units+:units_in,version=version+1
                 WHERE user_id=:user_id AND available_units>=:minimum'
            );
            $updateWallet->execute(['units_out'=>$units,'units_in'=>$units,'user_id'=>$userId,'minimum'=>$units]);
            if($updateWallet->rowCount()!==1) throw new DomainException('Wallet reservation lost its concurrency check.');

            $ledger=$this->pdo->prepare(
                "INSERT INTO ledger_transactions(operation_key,transaction_type,job_id,actor_user_id,reason)
                 VALUES(:operation_key,'reserve',:job_id,:actor_id,'generation quote reservation')"
            );
            $ledger->execute(['operation_key'=>'job:'.$jobId.':reserve','job_id'=>$jobId,'actor_id'=>$userId]);
            $ledgerId=(int)$this->pdo->lastInsertId();
            $entry=$this->pdo->prepare('INSERT INTO ledger_entries(transaction_id,account_code,user_id,delta_units) VALUES(:transaction_id,:account_code,:user_id,:delta)');
            $entry->execute(['transaction_id'=>$ledgerId,'account_code'=>'customer_available','user_id'=>$userId,'delta'=>-$units]);
            $entry->execute(['transaction_id'=>$ledgerId,'account_code'=>'customer_reserved','user_id'=>$userId,'delta'=>$units]);

            $markQuote=$this->pdo->prepare('UPDATE quotes SET used_at=UTC_TIMESTAMP(6) WHERE id=:id AND used_at IS NULL');
            $markQuote->execute(['id'=>(int)$quote['id']]);
            if($markQuote->rowCount()!==1) throw new DomainException('Quote was consumed concurrently.');

            $eventKey='job:'.$jobId.':reserved';
            $event=$this->pdo->prepare(
                "INSERT INTO job_events(job_id,event_key,old_state,new_state,origin,redacted_payload)
                 VALUES(:job_id,:event_key,'created','reserved','customer',:payload)"
            );
            $event->execute(['job_id'=>$jobId,'event_key'=>$eventKey,'payload'=>json_encode(['quote_id'=>(int)$quote['id'],'reserved_units'=>$units],JSON_THROW_ON_ERROR)]);

            $outboxPayload=json_encode(['job_id'=>$jobId,'job_public_id'=>$publicId],JSON_THROW_ON_ERROR|JSON_UNESCAPED_SLASHES);
            $outbox=$this->pdo->prepare(
                "INSERT INTO outbox_messages(event_key,task_kind,entity_id,dedupe_key,payload_json,payload_sha256,state,available_at,attempts,max_attempts)
                 VALUES(:event_key,'generation.submit',:entity_id,:dedupe_key,:payload,:payload_hash,'pending',UTC_TIMESTAMP(6),0,8)"
            );
            $outbox->execute([
                'event_key'=>'job:'.$jobId.':submit','entity_id'=>$jobId,'dedupe_key'=>'job:'.$jobId.':submit',
                'payload'=>$outboxPayload,'payload_hash'=>hash('sha256',$outboxPayload)
            ]);

            $this->pdo->commit();
            return new GenerationSubmission($jobId,$publicId,'reserved',$units,false);
        } catch (Throwable $error) {
            if($this->pdo->inTransaction()) $this->pdo->rollBack();
            if($error instanceof PDOException && (string)$error->getCode()==='23000') {
                throw new DomainException('Generation request or quote was already submitted; retry with the same request key.',0,$error);
            }
            throw $error;
        }
    }
}
