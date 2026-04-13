from django.db import models
from ckeditor.fields import RichTextField

class Course(models.Model):
    title = models.CharField(max_length=255)
    description = RichTextField(blank=True, null=True)
    thumbnail = models.ImageField(upload_to='courses/', blank=True, null=True)
    slug = models.SlugField(unique=True)
    created_at = models.DateTimeField(auto_now_add=True)
    updated_at = models.DateTimeField(auto_now=True)

    def __str__(self):
        return self.title

class Lesson(models.Model):
    course = models.ForeignKey(Course, on_delete=models.CASCADE, related_name='lessons')
    title = models.CharField(max_length=255)
    description = RichTextField(blank=True, null=True)
    thumbnail = models.ImageField(upload_to='lessons/', blank=True, null=True)
    slug = models.SlugField()
    order = models.PositiveIntegerField(default=0)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ['order', 'created_at']

    def __str__(self):
        return f"{self.course.title} - {self.title}"

class Topic(models.Model):
    lesson = models.ForeignKey(Lesson, on_delete=models.CASCADE, related_name='topics')
    title = models.CharField(max_length=255)
    description = RichTextField(blank=True, null=True)
    thumbnail = models.ImageField(upload_to='topics/', blank=True, null=True)
    slug = models.SlugField()
    order = models.PositiveIntegerField(default=0)
    created_at = models.DateTimeField(auto_now_add=True)

    class Meta:
        ordering = ['order', 'created_at']

    def __str__(self):
        return f"{self.lesson.title} - {self.title}"

class SectionType(models.Model):
    title = models.CharField(max_length=100)
    icon_class = models.CharField(max_length=100, help_text="FontAwesome class, e.g., fa-book")
    is_starred = models.BooleanField(default=False)

    def __cl__(self):
        return self.title

class TopicSection(models.Model):
    topic = models.ForeignKey(Topic, on_delete=models.CASCADE, related_name='sections')
    section_type = models.ForeignKey(SectionType, on_delete=models.PROTECT)
    content = RichTextField()
    order = models.PositiveIntegerField(default=0)

    class Meta:
        ordering = ['order']

class Flashcard(models.Model):
    topic = models.ForeignKey(Topic, on_delete=models.CASCADE, related_name='flashcards')
    question = models.TextField()
    answer = models.TextField()
    created_at = models.DateTimeField(auto_now_add=True)

    def __str__(self):
        return self.question[:50]

class Test(models.Model):
    topic = models.ForeignKey(Topic, on_delete=models.CASCADE, related_name='tests')
    identifier = models.CharField(max_length=100, blank=True, null=True)
    question = RichTextField()
    option1 = models.CharField(max_length=255)
    option2 = models.CharField(max_length=255)
    option3 = models.CharField(max_length=255)
    option4 = models.CharField(max_length=255)
    correct_option = models.IntegerField(choices=[(1, 'Option 1'), (2, 'Option 2'), (3, 'Option 3'), (4, 'Option 4')])
    explanation = RichTextField(blank=True, null=True)
    created_at = models.DateTimeField(auto_now_add=True)

    def __str__(self):
        return self.identifier if self.identifier else f"Test {self.id}"
