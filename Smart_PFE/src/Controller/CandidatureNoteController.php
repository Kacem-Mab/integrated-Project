<?php

namespace App\Controller;

use App\Entity\Candidature;
use App\Entity\CandidatureNote;
use App\Form\CandidatureNoteType;
use App\Repository\CandidatureNoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/establishment/candidatures/{candidatureId}/notes')]
#[IsGranted('ROLE_ESTABLISHMENT')]
class CandidatureNoteController extends AbstractController
{
    public function __construct(
        private EntityManagerInterface $entityManager,
        private CandidatureNoteRepository $noteRepository,
    ) {
    }

    private function ensureCandidatureBelongsToEstablishment(Candidature $candidature): void
    {
        $establishment = $this->getUser()?->getEstablishment();
        if (!$establishment || $candidature->getOffer()->getEstablishment() !== $establishment) {
            throw $this->createAccessDeniedException('You can only manage notes for candidatures of your establishment.');
        }
    }

    #[Route('/add', name: 'establishment_candidature_note_add', methods: ['POST'])]
    public function add(Request $request, int $candidatureId): Response
    {
        $candidature = $this->entityManager->getRepository(Candidature::class)->find($candidatureId);
        
        if (!$candidature) {
            throw $this->createNotFoundException('Candidature not found');
        }
        
        $this->ensureCandidatureBelongsToEstablishment($candidature);

        $note = new CandidatureNote();
        $note->setCandidature($candidature);
        $note->setAuthor($this->getUser());

        $noteForm = $this->createForm(CandidatureNoteType::class, $note);
        $noteForm->handleRequest($request);

        if ($noteForm->isSubmitted() && $noteForm->isValid()) {
            $this->entityManager->persist($note);
            $this->entityManager->flush();

            $this->addFlash('success', 'Note added successfully.');
            return $this->redirectToRoute('establishment_candidature_decision', ['id' => $candidatureId]);
        }

        // If form is invalid, re-render the decision page with errors
        // Load the decision form
        $decisionForm = $this->createForm(\App\Form\CandidatureDecisionType::class, $candidature);
        
        // Load notes for this candidature
        $notes = $this->noteRepository->findByCandidature($candidature);

        return $this->render('establishment/candidatures/decision.html.twig', [
            'candidature' => $candidature,
            'form' => $decisionForm->createView(),
            'notes' => $notes,
            'noteForm' => $noteForm->createView(),
        ]);
    }

    #[Route('/{id}/edit', name: 'establishment_candidature_note_edit', methods: ['GET', 'POST'])]
    public function edit(Request $request, int $candidatureId, CandidatureNote $note): Response
    {
        $candidature = $note->getCandidature();
        
        if ($candidature->getId() !== $candidatureId) {
            throw $this->createNotFoundException('Note does not belong to this candidature');
        }
        
        $this->ensureCandidatureBelongsToEstablishment($candidature);

        // Only the author can edit their own note
        if ($note->getAuthor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only edit your own notes.');
        }

        $form = $this->createForm(CandidatureNoteType::class, $note);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->flush();
            $this->addFlash('success', 'Note updated successfully.');
            return $this->redirectToRoute('establishment_candidature_decision', ['id' => $candidatureId]);
        }

        return $this->render('establishment/candidatures/note_edit.html.twig', [
            'form' => $form->createView(),
            'note' => $note,
            'candidature' => $candidature,
        ]);
    }

    #[Route('/{id}/delete', name: 'establishment_candidature_note_delete', methods: ['POST'])]
    public function delete(Request $request, int $candidatureId, CandidatureNote $note): Response
    {
        $candidature = $note->getCandidature();
        
        if ($candidature->getId() !== $candidatureId) {
            throw $this->createNotFoundException('Note does not belong to this candidature');
        }
        
        $this->ensureCandidatureBelongsToEstablishment($candidature);

        // Only the author can delete their own note
        if ($note->getAuthor() !== $this->getUser()) {
            throw $this->createAccessDeniedException('You can only delete your own notes.');
        }

        if ($this->isCsrfTokenValid('delete_note_' . $note->getId(), (string) $request->request->get('_token'))) {
            $this->entityManager->remove($note);
            $this->entityManager->flush();
            $this->addFlash('success', 'Note deleted successfully.');
        }

        return $this->redirectToRoute('establishment_candidature_decision', ['id' => $candidatureId]);
    }
}
