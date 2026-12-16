<?php

namespace Tests\Unit\WorkshopMarkdown;

use App\Services\WorkshopMarkdown\WorkshopMarkdownException;
use App\Services\WorkshopMarkdown\WorkshopMarkdownParser;
use PHPUnit\Framework\TestCase;

class WorkshopMarkdownParserTest extends TestCase
{
    private function parse(string $md): array
    {
        return (new WorkshopMarkdownParser)->parse($md);
    }

    /** @return list<string> */
    private function errors(string $md): array
    {
        try {
            $this->parse($md);
        } catch (WorkshopMarkdownException $e) {
            return $e->errors;
        }
        $this->fail('Une erreur était attendue.');
    }

    public function test_it_parses_the_reference_example(): void
    {
        $out = $this->parse((string) file_get_contents(__DIR__.'/../../../database/seeders/content/docker-conteneurs.md'));

        $this->assertSame('Docker et conteneurs', $out['workshop']['title']);
        $this->assertSame(['reseaux', 'orange', 'cube'], [$out['workshop']['category'], $out['workshop']['gradient'], $out['workshop']['illustration']]);
        $this->assertCount(2, $out['lessons']);
        $this->assertSame(['Images et conteneurs', 'exercice', 20], [$out['lessons'][0]['title'], $out['lessons'][1]['kind'], $out['lessons'][1]['duration_minutes']]);
        // Le « # Lance nginx… » du bloc bash n'est pas pris pour une section.
        $this->assertStringContainsString('# Lance nginx', $out['lessons'][0]['content_md']);
        $this->assertStringStartsWith('## Une image', $out['lessons'][0]['content_md']);

        $this->assertCount(3, $out['quiz']);
        $this->assertSame('Que fait `docker ps` ?', $out['quiz'][0]['prompt']);
        $this->assertSame([true, false, false, false], array_column($out['quiz'][0]['options'], 'is_correct'));
        $this->assertTrue($out['quiz'][1]['options'][1]['is_correct']);

        $this->assertCount(2, $out['qa']);
        $this->assertSame('Image ou conteneur ?', $out['qa'][0]['short_title']);
        $this->assertSame('Pense à une classe et à ses objets.', $out['qa'][0]['hint']);
        $this->assertSame('bash', $out['qa'][0]['code_language']);
        $this->assertStringContainsString('docker run -d --name web1 nginx', (string) $out['qa'][0]['code_example']);
        $this->assertStringNotContainsString('```', $out['qa'][0]['answer_md']);
    }

    public function test_it_is_tolerant_with_ai_output(): void
    {
        $md = "```markdown\r\n---\r\ntitre: \"Git\"\r\ndescription: Commits et branches.\r\ncatégorie: Programmation\r\n---\r\n\r\n# Quiz\r\n\r\n## Question 1 : Que fait git add ?\r\n- [ ] Pousse\r\n- [X] Indexe les changements\r\n**Explication :** Prépare le prochain commit.\r\n```";
        $out = $this->parse($md);

        $this->assertSame('Git', $out['workshop']['title']);
        $this->assertSame(['algo', 'pink', 'cube'], [$out['workshop']['category'], $out['workshop']['gradient'], $out['workshop']['illustration']]);
        $this->assertSame([], $out['lessons']);
        $this->assertSame('Que fait git add ?', $out['quiz'][0]['prompt']);
        $this->assertTrue($out['quiz'][0]['options'][1]['is_correct']);
        $this->assertSame('Prépare le prochain commit.', $out['quiz'][0]['explanation']);
    }

    public function test_it_reports_errors_with_line_numbers(): void
    {
        $errors = $this->errors("---\ntitre: T\n---\n\n# Quiz\n\n## Deux bonnes ?\n- [x] A\n- [x] B\nExplication : non.\n\n# Annexes\ntexte");

        $this->assertContains('En-tête : « description: … » est obligatoire (une ou deux phrases).', $errors);
        $this->assertContains('Ligne 7 : « Deux bonnes ? » doit avoir exactement une bonne réponse « - [x] », elle en a 2.', $errors);
        $this->assertTrue(collect($errors)->contains(fn ($e) => str_starts_with($e, 'Ligne 12 : section inconnue')));
    }

    public function test_it_requires_a_front_matter_and_some_content(): void
    {
        $errors = $this->errors("# Leçon : Sans en-tête\n\nBonjour");
        $this->assertStringStartsWith('Ligne 1 : le fichier doit commencer', $errors[0]);

        $errors = $this->errors("---\ntitre: T\ndescription: D\n---\n");
        $this->assertContains('Aucun contenu trouvé : ajoute au moins une section « # Leçon : … », « # Quiz » ou « # Pas à pas ».', $errors);
    }

    public function test_cards_need_question_hint_and_answer(): void
    {
        $errors = $this->errors("---\ntitre: T\ndescription: D\n---\n# Pas à pas\n## Carte\nQuestion : Pourquoi ?\nRéponse : Parce que.");
        $this->assertContains('Ligne 6 : la carte « Carte » n’a pas de ligne « Indice : ».', $errors);
    }
}
