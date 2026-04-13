from django.db import models
from django.conf import settings
from courses.models import Flashcard

class LeitnerBox(models.Model):
    title = models.CharField(max_length=255)
    flashcards = models.ManyToManyField(Flashcard, related_name='boxes', blank=True)

    def __str__(self):
        return self.title

class UserProgress(models.Model):
    user = models.ForeignKey(settings.AUTH_USER_MODEL, on_delete=models.CASCADE)
    card = models.ForeignKey(Flashcard, on_delete=models.CASCADE)
    box = models.ForeignKey(LeitnerBox, on_delete=models.CASCADE)
    next_review = models.DateTimeField(null=True, blank=True)
    last_status = models.IntegerField(default=0) # 1: fail, 2: doubt, 3: pass

    class Meta:
        unique_together = ('user', 'card')

    def __str__(self):
        return f"{self.user.username} - {self.card.id}"
