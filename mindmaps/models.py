from django.db import models

class MindMap(models.Model):
    title = models.CharField(max_length=255)
    data = models.TextField(help_text="Mind map data in text format")
    layout = models.CharField(max_length=20, choices=[('both', 'Both Sides'), ('right', 'Single Side')], default='both')
    created_at = models.DateTimeField(auto_now_add=True)

    def __str__(self):
        return self.title
