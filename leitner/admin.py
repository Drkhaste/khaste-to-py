from django.contrib import admin
from .models import LeitnerBox, UserProgress

@admin.register(LeitnerBox)
class LeitnerBoxAdmin(admin.ModelAdmin):
    list_display = ('title',)
    filter_horizontal = ('flashcards',)

@admin.register(UserProgress)
class UserProgressAdmin(admin.ModelAdmin):
    list_display = ('user', 'card', 'box', 'next_review', 'last_status')
    list_filter = ('user', 'box', 'last_status')
