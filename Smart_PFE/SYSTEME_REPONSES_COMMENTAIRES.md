# 💬 Système de réponses aux commentaires (Thread)

## 🎯 FONCTIONNALITÉ

Permettre aux utilisateurs de répondre à un commentaire existant, créant ainsi un fil de discussion (thread).

## 📊 STRUCTURE ACTUELLE

La table `comments` a déjà le champ `parent_id` qui permet de créer des réponses:

```sql
CREATE TABLE comments (
    id INT PRIMARY KEY,
    parent_id INT NULL,  -- ID du commentaire parent (NULL si c'est un commentaire principal)
    -- autres champs...
    FOREIGN KEY (parent_id) REFERENCES comments(id) ON DELETE CASCADE
);
```

## 🔧 IMPLÉMENTATION

### 1. Route pour répondre à un commentaire

**URL**: `/comments/{id}/reply`

**Méthode**: GET et POST

**Fonctionnement**:
- Affiche un formulaire pré-rempli avec le contexte du commentaire parent
- Le champ `parent_id` est automatiquement défini
- Le `commentable_type` et `commentable_id` sont hérités du parent

### 2. Affichage des réponses

**Deux options d'affichage**:

#### Option A: Affichage en liste plate (Simple)
```
📝 Commentaire principal
   ↳ 💬 Réponse 1
   ↳ 💬 Réponse 2
```

#### Option B: Affichage en arbre (Avancé)
```
📝 Commentaire principal
   ↳ 💬 Réponse 1
      ↳ 💬 Réponse à la réponse 1
   ↳ 💬 Réponse 2
```

## 📝 PROPOSITION D'IMPLÉMENTATION

### Étape 1: Ajouter la route de réponse dans le contrôleur

```php
/**
 * Reply to a comment
 */
#[Route('/{id}/reply', name: 'comment_reply', methods: ['GET', 'POST'])]
#[IsGranted('ROLE_USER')]
public function reply(Request $request, Comment $parentComment): Response
{
    // Créer un nouveau commentaire
    $reply = new Comment();
    $reply->setParentId($parentComment->getId());
    $reply->setCommentableTypeValue($parentComment->getCommentableTypeValue());
    $reply->setCommentableId($parentComment->getCommentableId());
    $reply->setAuthor($this->getUser());
    
    // Valeurs par défaut
    $reply->setCommentType('question');
    $reply->setTarget('other');
    $reply->setImportance('medium');
    
    $form = $this->createForm(CommentType::class, $reply);
    $form->handleRequest($request);

    if ($form->isSubmitted() && $form->isValid()) {
        $this->entityManager->persist($reply);
        $this->entityManager->flush();
        
        $this->addFlash('success', 'Reply added successfully!');
        
        return $this->redirectToRoute('comment_by_element', [
            'type' => $reply->getCommentableTypeValue(),
            'id' => $reply->getCommentableId()
        ]);
    }

    return $this->render('comment/reply.html.twig', [
        'parentComment' => $parentComment,
        'reply' => $reply,
        'form' => $form,
    ]);
}
```

### Étape 2: Créer le template de réponse

**`templates/comment/reply.html.twig`**:
```twig
{% extends 'layouts/edu_meeting_base.html.twig' %}

{% block title %}Reply to Comment - Smart PFE{% endblock %}

{% block body %}
<section class="contact-us" id="contact">
    <div class="container">
      <div class="row">
        <div class="col-lg-9 align-self-center">
          <div class="row">
            <div class="col-lg-12">
              <div class="section-heading">
                <h2>💬 Reply to Comment</h2>
                <p>Respond to the comment below</p>
              </div>
            </div>
            
            {# Afficher le commentaire parent #}
            <div class="col-lg-12">
              <div class="parent-comment-box">
                <h5>Original Comment:</h5>
                <div class="parent-comment">
                  <div class="author">
                    <strong>{{ parentComment.author ? parentComment.author.name : 'Unknown' }}</strong>
                    <span class="date">{{ parentComment.createdAt|date('M d, Y') }}</span>
                  </div>
                  {% if parentComment.subject %}
                  <h6>{{ parentComment.subject }}</h6>
                  {% endif %}
                  <p>{{ parentComment.content|nl2br }}</p>
                </div>
              </div>
            </div>
            
            {# Formulaire de réponse #}
            <div class="col-lg-12">
              {{ form_start(form, {'attr': {'id': 'contact', 'novalidate': 'novalidate'}}) }}
                <div class="row">
                  <div class="col-lg-12">
                    <fieldset>
                      {{ form_label(form.subject, 'Subject *') }}
                      {{ form_widget(form.subject) }}
                      {% if form.subject.vars.errors|length > 0 %}
                        <div class="error-message">
                          {% for error in form.subject.vars.errors %}
                            <i class="fa fa-exclamation-circle"></i> {{ error.message }}
                          {% endfor %}
                        </div>
                      {% endif %}
                    </fieldset>
                  </div>
                  
                  <div class="col-lg-12">
                    <fieldset>
                      {{ form_label(form.content, 'Your Reply *') }}
                      {{ form_widget(form.content) }}
                      {% if form.content.vars.errors|length > 0 %}
                        <div class="error-message">
                          {% for error in form.content.vars.errors %}
                            <i class="fa fa-exclamation-circle"></i> {{ error.message }}
                          {% endfor %}
                        </div>
                      {% endif %}
                    </fieldset>
                  </div>
                  
                  {# Autres champs... #}
                  
                  <div class="col-lg-12">
                    <fieldset>
                      <button type="submit" class="button">
                        <i class="fa fa-reply"></i> Post Reply
                      </button>
                      <a href="{{ path('comment_by_element', {'type': parentComment.commentableTypeValue, 'id': parentComment.commentableId}) }}" class="button" style="background-color: #6c757d;">
                        <i class="fa fa-times"></i> Cancel
                      </a>
                    </fieldset>
                  </div>
                </div>
              {{ form_end(form) }}
            </div>
          </div>
        </div>
      </div>
    </div>
</section>
{% endblock %}
```

### Étape 3: Modifier l'affichage des commentaires pour montrer les réponses

**Dans `templates/comment/by_element.html.twig`**:

```twig
{% for comment in comments %}
  {% if comment.parentId is null %} {# Afficher uniquement les commentaires principaux #}
  <div class="col-lg-12">
    <div class="comment-card">
      {# Contenu du commentaire principal #}
      
      {# Bouton de réponse #}
      <div class="comment-footer">
        <a href="{{ path('comment_reply', {'id': comment.id}) }}" class="btn-action reply">
          <i class="fa fa-reply"></i> Reply
        </a>
        {# Autres boutons... #}
      </div>
      
      {# Afficher les réponses #}
      {% set replies = comment.replies %}
      {% if replies|length > 0 %}
      <div class="replies-section">
        <h6>{{ replies|length }} Reply{{ replies|length > 1 ? 'ies' : '' }}</h6>
        {% for reply in replies %}
        <div class="reply-card">
          <div class="reply-header">
            <strong>{{ reply.author ? reply.author.name : 'Unknown' }}</strong>
            <span class="reply-date">{{ reply.createdAt|date('M d, Y') }}</span>
          </div>
          {% if reply.subject %}
          <h6>{{ reply.subject }}</h6>
          {% endif %}
          <p>{{ reply.content|nl2br }}</p>
        </div>
        {% endfor %}
      </div>
      {% endif %}
    </div>
  </div>
  {% endif %}
{% endfor %}
```

### Étape 4: Charger les réponses dans le repository

**Dans `src/Repository/CommentRepository.php`**:

```php
public function findWithReplies(string $type, int $elementId): array
{
    // Récupérer tous les commentaires (parents et réponses)
    $allComments = $this->findBy([
        'commentableTypeValue' => $type,
        'commentableId' => $elementId
    ], ['createdAt' => 'ASC']);
    
    // Charger les auteurs
    $allComments = $this->loadAuthors($allComments);
    
    // Organiser en arbre (parents avec leurs réponses)
    $commentTree = [];
    $repliesMap = [];
    
    // Première passe: séparer parents et réponses
    foreach ($allComments as $comment) {
        if ($comment->getParentId() === null) {
            $commentTree[$comment->getId()] = $comment;
        } else {
            if (!isset($repliesMap[$comment->getParentId()])) {
                $repliesMap[$comment->getParentId()] = [];
            }
            $repliesMap[$comment->getParentId()][] = $comment;
        }
    }
    
    // Deuxième passe: attacher les réponses aux parents
    foreach ($commentTree as $parentId => $parent) {
        if (isset($repliesMap[$parentId])) {
            foreach ($repliesMap[$parentId] as $reply) {
                $parent->addReply($reply);
            }
        }
    }
    
    return array_values($commentTree);
}
```

## 🎨 STYLES CSS POUR LES RÉPONSES

```css
/* Parent comment box */
.parent-comment-box {
    background: #f8f9fa;
    border-left: 4px solid #f5a425;
    border-radius: 10px;
    padding: 20px;
    margin-bottom: 30px;
}

.parent-comment-box h5 {
    font-size: 14px;
    color: #666;
    margin-bottom: 15px;
    text-transform: uppercase;
    letter-spacing: 0.5px;
}

.parent-comment {
    background: white;
    padding: 15px;
    border-radius: 8px;
}

.parent-comment .author {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
    padding-bottom: 10px;
    border-bottom: 1px solid #eee;
}

.parent-comment .date {
    color: #999;
    font-size: 13px;
}

/* Replies section */
.replies-section {
    margin-top: 20px;
    padding-top: 20px;
    border-top: 2px solid #f8f9fa;
}

.replies-section h6 {
    font-size: 14px;
    color: #666;
    margin-bottom: 15px;
    font-weight: 600;
}

.reply-card {
    background: #f8f9fa;
    border-left: 3px solid #17a2b8;
    border-radius: 8px;
    padding: 15px;
    margin-bottom: 10px;
    margin-left: 30px;
}

.reply-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 10px;
}

.reply-date {
    color: #999;
    font-size: 12px;
}

.reply-card h6 {
    font-size: 14px;
    font-weight: 600;
    color: #1e1e1e;
    margin-bottom: 8px;
}

.reply-card p {
    font-size: 14px;
    line-height: 1.6;
    color: #666;
    margin: 0;
}

/* Reply button */
.btn-action.reply {
    background: #17a2b8;
    color: white;
}

.btn-action.reply:hover {
    background: #138496;
    transform: translateY(-2px);
}
```

## 📋 RÉSUMÉ DE L'IMPLÉMENTATION

### Ce qui existe déjà:
- ✅ Champ `parent_id` dans la table
- ✅ Relation dans l'entité Comment
- ✅ Méthodes `addReply()` et `getReplies()` dans l'entité

### Ce qu'il faut ajouter:
1. ✅ Route `/comments/{id}/reply` dans le contrôleur
2. ✅ Méthode `reply()` dans CommentController
3. ✅ Template `reply.html.twig`
4. ✅ Bouton "Reply" dans l'affichage des commentaires
5. ✅ Section d'affichage des réponses
6. ✅ Méthode `findWithReplies()` dans le repository
7. ✅ Styles CSS pour les réponses

## 🎯 VOULEZ-VOUS QUE JE L'IMPLÉMENTE?

Je peux implémenter cette fonctionnalité complète maintenant. Dites-moi si vous voulez:

**Option 1**: Implémentation complète avec affichage en arbre
**Option 2**: Implémentation simple avec affichage en liste plate
**Option 3**: Juste le bouton "Reply" pour l'instant, on verra l'affichage plus tard

Quelle option préférez-vous? 🚀
