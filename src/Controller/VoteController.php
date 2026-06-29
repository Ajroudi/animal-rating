<?php

namespace App\Controller;

use App\Entity\Vote;
use App\Form\VoteType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class VoteController extends AbstractController
{
    #[Route('/', name: 'vote_submit')]
    public function index(Request $request, EntityManagerInterface $em): Response
    {
        $vote = new Vote();

        $form = $this->createForm(VoteType::class, $vote);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $em->persist($vote);
            $em->flush();

            $this->addFlash('success', 'Vote saved successfully');

            return $this->redirectToRoute('vote_submit');
        }

        return $this->render('vote/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}