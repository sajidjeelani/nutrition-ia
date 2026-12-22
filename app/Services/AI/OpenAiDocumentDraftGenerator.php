<?php
namespace App\Services\AI;

use App\Services\Documents\DocumentDraftGenerator;
use Illuminate\Http\Client\ConnectionException;
use JsonException;

final class OpenAiDocumentDraftGenerator implements DocumentDraftGenerator
{
    public function __construct(private OpenAiClient $client) {}
    public function generate(string $instructions,array $input,array $schema):array
    {
        try {
            $response=$this->client->request()->post('/responses',[
                'model'=>config('voice-poc.extraction_model'),'store'=>false,'max_output_tokens'=>6000,
                'instructions'=>$instructions,
                'input'=>[['role'=>'user','content'=>[['type'=>'input_text','text'=>json_encode($input,JSON_UNESCAPED_UNICODE)]]]],
                'text'=>['format'=>['type'=>'json_schema','name'=>'clinical_document','strict'=>true,'schema'=>$schema]],
            ]);
            $this->client->check($response,'clinical_document');$body=$response->json();
            if (($body['status']??null)!=='completed') throw new AiPipelineException('invalid_response');
            $parts=[];
            foreach ($body['output']??[] as $item) foreach ($item['content']??[] as $part) {
                if (($part['type']??null)==='refusal') throw new AiPipelineException('refused');
                if (($part['type']??null)==='output_text'&&is_string($part['text']??null)) $parts[]=$part['text'];
            }
            $result=json_decode(implode('',$parts),true,32,JSON_THROW_ON_ERROR);
            if (!is_array($result)) throw new AiPipelineException('invalid_response');
            return $result;
        } catch (ConnectionException) {throw new AiPipelineException('timeout');}
        catch (JsonException) {throw new AiPipelineException('invalid_response');}
    }
}
