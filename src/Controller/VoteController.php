<?php

namespace App\Controller;

use App\Entity\Vote;
use App\Form\VoteType;
use App\Repository\VoteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

class VoteController extends AbstractController
{
    #[Route('/', name: 'vote_submit', methods: ['GET', 'POST'])]
    public function index(Request $request, EntityManagerInterface $em, VoteRepository $votes): Response
    {
        $form = $this->createForm(VoteType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $submitted = $form->getData();

            $vote = $votes->findOneByName($submitted->getName()) ?? new Vote();
            $vote->setName($submitted->getName());
            $vote->setAnimal($submitted->getAnimal());
            $vote->setScore($submitted->getScore());

            $em->persist($vote);
            $em->flush();

            $this->addFlash('success', 'Your vote has been saved.');

            return $this->redirectToRoute('vote_submit');
        }

        return $this->render('vote/index.html.twig', [
            'form' => $form,
        ]);
    }
}
