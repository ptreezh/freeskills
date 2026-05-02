"""
Semantic Search Service for FreeAgentSkills.com

This service integrates with an LLM API to provide semantic search capabilities
for finding skills based on meaning rather than keyword matching.
"""

import os
import json
from typing import List, Dict, Any
from openai import OpenAI
from dotenv import load_dotenv

# Load environment variables
load_dotenv()

class SemanticSearchService:
    def __init__(self):
        """Initialize the semantic search service with API configuration."""
        self.client = OpenAI(
            base_url=os.getenv("OPENAI_BASE_URL", "https://integrate.api.nvidia.com/v1"),
            api_key=os.getenv("OPENAI_API_KEY", "")
        )
        self.model = os.getenv("MODEL_NAME", "nvidia/nemotron-4-340b-instruct")
    
    def search_skills(self, query: str, limit: int = 10) -> Dict[str, Any]:
        """
        Perform semantic search for skills based on user query.
        
        Args:
            query: Natural language search query
            limit: Maximum number of results to return
            
        Returns:
            Dictionary containing search results and metadata
        """
        try:
            # Prepare the system message to guide the LLM
            system_message = (
                "You are a semantic search assistant for AI skills. "
                "Given a user's query, identify the key concepts and suggest relevant skills "
                "that match the semantic meaning rather than just keyword matching. "
                "Respond with a list of relevant skill categories and functions. "
                "Only return the skill IDs that match the user's intent in the format: "
                "['skill_id_1', 'skill_id_2', ...]"
            )
            
            # Create the completion request
            completion = self.client.chat.completions.create(
                model=self.model,
                messages=[
                    {"role": "system", "content": system_message},
                    {"role": "user", "content": query}
                ],
                temperature=0.3,
                max_tokens=500
            )
            
            # Extract the response
            content = completion.choices[0].message.content.strip()
            
            # Process the response to extract relevant skill IDs
            relevant_skills = self.extract_skill_ids(content)
            
            # Retrieve the actual skill data
            skills = self.get_skills_by_ids(relevant_skills, limit)
            
            return {
                "success": True,
                "query": query,
                "results": skills,
                "semantic_match": True,
                "total_results": len(skills)
            }
            
        except Exception as e:
            # Log the error
            print(f"Semantic search error: {str(e)}")
            
            # Fall back to traditional search
            return self.fallback_search(query, limit)
    
    def extract_skill_ids(self, content: str) -> List[str]:
        """
        Extract skill IDs from LLM response.
        This is a simplified extraction - in practice, you'd want more robust parsing.
        """
        import re
        # Look for skill IDs in the response
        # This could be improved to handle various formats
        pattern = r"'([^']*)'|\"([^\"]*)\""
        matches = re.findall(pattern, content)
        
        # Extract non-empty matches
        skill_ids = []
        for match in matches:
            # Each match is a tuple, take the non-empty element
            skill_id = match[0] if match[0] else match[1]
            if skill_id.startswith('skill_'):
                skill_ids.append(skill_id)
        
        return list(set(skill_ids))  # Return unique IDs
    
    def get_skills_by_ids(self, skill_ids: List[str], limit: int) -> List[Dict]:
        """
        Retrieve skills by their IDs from the local data store.
        """
        if not skill_ids:
            return []
        
        skills = []
        skills_file = os.path.join(os.path.dirname(__file__), "data", "skills.json")
        
        if not os.path.exists(skills_file):
            return []
        
        try:
            with open(skills_file, 'r', encoding='utf-8') as f:
                all_skills = json.load(f)
            
            # Filter skills by the identified IDs
            for skill in all_skills:
                if skill.get('id') in skill_ids and len(skills) < limit:
                    skills.append(skill)
                    
        except Exception as e:
            print(f"Error reading skills file: {str(e)}")
            return []
        
        return skills
    
    def fallback_search(self, query: str, limit: int) -> Dict[str, Any]:
        """
        Fallback to traditional keyword search if semantic search fails.
        """
        try:
            skills_file = os.path.join(os.path.dirname(__file__), "data", "skills.json")
            
            if not os.path.exists(skills_file):
                return {
                    "success": False,
                    "query": query,
                    "results": [],
                    "semantic_match": False,
                    "fallback_used": True,
                    "error": "Skills data file not found"
                }
            
            with open(skills_file, 'r', encoding='utf-8') as f:
                all_skills = json.load(f)
            
            query_lower = query.lower()
            results = []
            
            for skill in all_skills:
                match = False
                
                # Check various fields for keyword match
                if isinstance(skill, dict):
                    name = skill.get('name', '').lower()
                    description = skill.get('description', '').lower()
                    tags = skill.get('tags', [])
                    
                    if query_lower in name or query_lower in description:
                        match = True
                    elif isinstance(tags, list):
                        for tag in tags:
                            if query_lower in str(tag).lower():
                                match = True
                                break
                
                if match and len(results) < limit:
                    results.append(skill)
            
            return {
                "success": True,
                "query": query,
                "results": results,
                "semantic_match": False,
                "fallback_used": True,
                "total_results": len(results)
            }
            
        except Exception as e:
            return {
                "success": False,
                "query": query,
                "results": [],
                "semantic_match": False,
                "fallback_used": True,
                "error": str(e)
            }


# Example usage:
if __name__ == "__main__":
    # Initialize the service
    semantic_search = SemanticSearchService()
    
    # Example search query
    query = "Analyze social media data and generate reports"
    
    print(f"Performing semantic search for: '{query}'")
    results = semantic_search.search_skills(query, limit=5)
    
    print(f"Success: {results['success']}")
    print(f"Semantic match: {results['semantic_match']}")
    print(f"Fallback used: {results.get('fallback_used', False)}")
    print(f"Total results: {results['total_results'] if 'total_results' in results else len(results['results'])}")
    
    for i, skill in enumerate(results['results']):
        print(f"  {i+1}. {skill.get('name', 'Unnamed Skill')}")
        print(f"     Description: {skill.get('description', 'No description')}")
        print()