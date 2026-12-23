---
title: 'Catalog | Contest Design | Organization'
---

- [The *basic* template set](#the-basic-template-set)

---

## About Contest Catalog in yaPCP

On a platform designed for the planning and management of photography competitions,
we didn’t shy away from creating a basic yet comprehensive online catalogue
for the competition.
One of the details required for organising the competition is the web address
where the competition catalogue can be viewed, or the page from which it
can be downloaded.

We’ve already come across some wonderful, truly fascinating interactive
catalogues online, whilst here, on a much more modest scale, we’re offering
a minimalist experience straight out of the 2000s. You’re therefore free
to request the competition material and create a stunning web catalogue
of your own.

*Translated with DeepL.com (free version)*

---

## The basic template set

When leafing through a catalogue, you’ll notice that the pages it consists
of – whether it’s a web catalogue or a PDF – aren’t all the same.
We’ve therefore defined a handful of page formats whose purpose is clear
from the file name.

![Template contest set](./about_img01.png)

We’ve therefore put together an easy-to-understand system, comprising a handful of page templates for the catalogue, FYI namely:

1. the blank page, which acts as a separator – and just think about it: it does nothing, but it solves a problem.  
  `blank.part.html`
1. the page for shortlisted images, with the artist’s name and title – you can’t go any simpler than that  
  `image-top-caption.part.html`  
  `image-left-caption.part.html`  
  `image-centered-caption.part.html`  
1. the page for award-winning images, with the award, artist’s name and title  
  `winner_work.part.html`
1. the page for award-winning people or group, with the award, and artist’s name  
  `winner_name.html.part`
1. the competition cover page, featuring the competition name and the organising body  
  `competition-cover.part.html`
1. the section theme cover page
  `section-cover.part.html`

Each of these is copied as-is into the competition area, where they can be edited and replaced (🗒️ actually it's a TODO reminder), with clear placeholders in double squared branches, i.e. \[\[ imageTitle ]] .  

We have provided also a basic set of css and javascript to manage presentation in 🖥️ full page, and ◀️ prev / ▶️ next buttons.

## Samples

Here is a series of screenshots illustrating the basic version of the catalogue. Could it be improved? Certainly.

### Where is Catalog(s)

In your personal dashboard search for *Closed contest Board* link.  
(Note: here *closed* is related to participation window)
In the row a Catalog link should point to your external Catalog or our
proposed

![_](samples_img01.png)

&nbsp;

In the row a *Catalog* link should point to your external Catalog or our
proposed

![_](samples_img02.png)

&nbsp;

Then you land in the first, empty page. But not really empty, in the
right-lower corner are placed 3 button for previous / next page, and
for fullscreen view. Act as a manual loop, previous on first page is
the last page, next of last page is first page.

![_](samples_img03.png)

&nbsp;

Second page, The Contest Cover.

![_](samples_img04.png)

&nbsp;

Fourth page, The Section-theme Cover.

![_](samples_img05.png)

&nbsp;

The first set consists of the images entered into the competition. Blimey, it looks as though something’s gone wrong… Where’s the caption?

![_](samples_img06.png)

&nbsp;

Must enlarge browser to 100% of screen,

![_](samples_img07.png)

&nbsp;

And better, use the fullscreen view.

![_](samples_img08.png)

&nbsp;

Section award cover

![_](samples_img09.png)

&nbsp;

Awarded page
![_](samples_img10.png)

&nbsp;

Contest award cover

![_](samples_img11.png)

&nbsp;

Contest award without images, the name *sound like*.

![_](samples_img12.png)

&nbsp;
