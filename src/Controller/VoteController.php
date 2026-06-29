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
        $form = $this->createForm(VoteType::class);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $data = $form->getData();

            $name = trim($data->getName());
            $animal = ucfirst(strtolower(trim($data->getAnimal())));
            $score = $data->getScore();

            $vote = $em->getRepository(Vote::class)->findOneBy(['name' => $name]);
            
            if (!$vote) {
                $vote = new Vote();
                $vote->setName($name);
                $entityManager->persist($vote);
            }
        
            $vote->setAnimal($animal);
            $vote->setScore($score);

            $em->flush();

            $this->addFlash('success', 'Your vote has been saved.');

            return $this->redirectToRoute('vote_submit');
        }

        return $this->render('vote/index.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}