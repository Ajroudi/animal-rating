<?php

namespace App\Controller;

use App\Entity\Vote;
use App\Form\VoteType;
use App\Service\VoteManager;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class VoteController extends AbstractController
{
    #[Route('/', name: 'vote_submit', methods: ['GET', 'POST'])]
    public function index(Request $request, VoteManager $voteManager): Response
    {
        $form = $this->createForm(VoteType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var Vote $submitted */
            $submitted = $form->getData();

            $voteManager->submit($submitted);

            $this->addFlash('success', 'Your vote has been saved.');

            return $this->redirectToRoute('vote_submit');
        }

        return $this->render('vote/index.html.twig', [
            'form' => $form,
        ]);
    }
}
